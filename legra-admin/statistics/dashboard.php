<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

// Overall stats
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'farmer'");
$stats['total_farmers'] = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM warehouses");
$stats['total_warehouses'] = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM appointments");
$stats['total_appointments'] = $stmt->fetch()['total'];

$stmt = $db->query("SELECT SUM(total_capacity) as total, SUM(occupied_capacity) as occupied FROM warehouses");
$capacity = $stmt->fetch();
$stats['total_capacity'] = $capacity['total'] ?? 0;
$stats['occupied_capacity'] = $capacity['occupied'] ?? 0;
$stats['utilization'] = $stats['total_capacity'] > 0 ? round(($stats['occupied_capacity'] / $stats['total_capacity']) * 100, 2) : 0;

// Monthly appointments trend
$stmt = $db->prepare("
    SELECT 
        DATE_FORMAT(scheduled_date, '%Y-%m') as month,
        COUNT(*) as count,
        SUM(expected_quantity) as quantity
    FROM appointments
    WHERE scheduled_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(scheduled_date, '%Y-%m')
    ORDER BY month
");
$stmt->execute();
$monthly_trend = $stmt->fetchAll();

// Grain type distribution
$stmt = $db->prepare("
    SELECT 
        grain_type,
        COUNT(*) as count,
        SUM(expected_quantity) as quantity,
        ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM appointments)), 2) as percentage
    FROM appointments
    GROUP BY grain_type
    ORDER BY quantity DESC
");
$stmt->execute();
$grain_distribution = $stmt->fetchAll();

// Warehouse performance
$stmt = $db->prepare("
    SELECT 
        w.name,
        w.total_capacity,
        w.occupied_capacity,
        COUNT(a.id) as appointments,
        ROUND((w.occupied_capacity / w.total_capacity) * 100, 2) as utilization,
        ROUND(IFNULL(AVG(d.quality_rating), 0), 2) as avg_quality
    FROM warehouses w
    LEFT JOIN appointments a ON w.id = a.warehouse_id
    LEFT JOIN deliveries d ON a.id = d.appointment_id
    GROUP BY w.id
    ORDER BY utilization DESC
");
$stmt->execute();
$warehouse_performance = $stmt->fetchAll();

// Farmer performance
$stmt = $db->prepare("
    SELECT 
        u.full_name,
        u.farm_name,
        COUNT(a.id) as total_appointments,
        SUM(CASE WHEN a.status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN a.status = 'MISSED' THEN 1 ELSE 0 END) as missed,
        SUM(a.expected_quantity) as total_quantity,
        ROUND((SUM(CASE WHEN a.status = 'COMPLETED' THEN 1 ELSE 0 END) * 100.0 / COUNT(*)), 2) as completion_rate,
        u.missed_appointments
    FROM users u
    LEFT JOIN appointments a ON u.id = a.farmer_id
    WHERE u.role = 'farmer'
    GROUP BY u.id
    HAVING total_appointments > 0
    ORDER BY total_quantity DESC
    LIMIT 10
");
$stmt->execute();
$top_farmers = $stmt->fetchAll();
?>

<div class="container-fluid mt-4">
    <h1 class="h2 mb-4">System Statistics & Analytics</h1>
    
    <!-- Summary Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Farmers</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_farmers']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Warehouses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_warehouses']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-building fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Appointments</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_appointments']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calendar-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Capacity Utilization</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['utilization']; ?>%</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-bar-chart fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Monthly Appointments Trend</h6>
                </div>
                <div class="card-body">
                    <canvas id="monthlyChart" height="100"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Grain Type Distribution</h6>
                </div>
                <div class="card-body">
                    <canvas id="grainChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Warehouse Performance -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Warehouse Performance</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Warehouse</th>
                            <th>Capacity</th>
                            <th>Occupied</th>
                            <th>Utilization</th>
                            <th>Appointments</th>
                            <th>Avg Quality</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($warehouse_performance as $warehouse): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($warehouse['name']); ?></td>
                            <td><?php echo number_format($warehouse['total_capacity'], 2); ?> tons</td>
                            <td><?php echo number_format($warehouse['occupied_capacity'], 2); ?> tons</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                        <div class="progress-bar 
                                            <?php echo $warehouse['utilization'] > 90 ? 'bg-danger' : ($warehouse['utilization'] > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                            role="progressbar" 
                                            style="width: <?php echo min($warehouse['utilization'], 100); ?>%">
                                        </div>
                                    </div>
                                    <span><?php echo $warehouse['utilization']; ?>%</span>
                                </div>
                            </td>
                            <td><?php echo $warehouse['appointments']; ?></td>
                            <td>
                                <?php if ($warehouse['avg_quality'] > 0): ?>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?php echo $i <= floor($warehouse['avg_quality']) ? '-fill' : ''; ?> text-warning"></i>
                                    <?php endfor; ?>
                                    <span class="ms-1">(<?php echo $warehouse['avg_quality']; ?>)</span>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Top Farmers -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Top Farmers by Quantity</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Farmer Name</th>
                            <th>Farm</th>
                            <th>Total Appointments</th>
                            <th>Completed</th>
                            <th>Missed</th>
                            <th>Total Quantity</th>
                            <th>Completion Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rank = 1; ?>
                        <?php foreach ($top_farmers as $farmer): ?>
                        <tr>
                            <td>
                                <?php if ($rank == 1): ?>
                                    <span class="badge bg-warning">1st</span>
                                <?php elseif ($rank == 2): ?>
                                    <span class="badge bg-secondary">2nd</span>
                                <?php elseif ($rank == 3): ?>
                                    <span class="badge bg-danger">3rd</span>
                                <?php else: ?>
                                    <span class="text-muted"><?php echo $rank; ?>th</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($farmer['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($farmer['farm_name']); ?></td>
                            <td><?php echo $farmer['total_appointments']; ?></td>
                            <td><?php echo $farmer['completed']; ?></td>
                            <td>
                                <?php if ($farmer['missed'] > 0): ?>
                                    <span class="badge bg-danger"><?php echo $farmer['missed']; ?> missed</span>
                                <?php else: ?>
                                    <span class="badge bg-success">0 missed</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo number_format($farmer['total_quantity'], 2); ?> kg</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                        <div class="progress-bar 
                                            <?php echo $farmer['completion_rate'] > 90 ? 'bg-success' : ($farmer['completion_rate'] > 70 ? 'bg-warning' : 'bg-danger'); ?>" 
                                            role="progressbar" 
                                            style="width: <?php echo min($farmer['completion_rate'], 100); ?>%">
                                        </div>
                                    </div>
                                    <span><?php echo $farmer['completion_rate']; ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php $rank++; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Monthly Chart
    var monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    var monthlyChart = new Chart(monthlyCtx, {
        type: 'line',
        data: {
            labels: [<?php echo implode(',', array_map(function($row) {
                return "'" . date('M Y', strtotime($row['month'] . '-01')) . "'";
            }, $monthly_trend)); ?>],
            datasets: [{
                label: 'Number of Appointments',
                data: [<?php echo implode(',', array_column($monthly_trend, 'count')); ?>],
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                fill: true,
                tension: 0.4
            }, {
                label: 'Total Quantity (kg)',
                data: [<?php echo implode(',', array_column($monthly_trend, 'quantity')); ?>],
                borderColor: '#1cc88a',
                backgroundColor: 'rgba(28, 200, 138, 0.1)',
                fill: true,
                tension: 0.4,
                yAxisID: 'y1'
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Appointments'
                    }
                },
                y1: {
                    position: 'right',
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Quantity (kg)'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    
    // Grain Distribution Chart
    var grainCtx = document.getElementById('grainChart').getContext('2d');
    var grainChart = new Chart(grainCtx, {
        type: 'doughnut',
        data: {
            labels: [<?php echo implode(',', array_map(function($row) {
                return "'" . $row['grain_type'] . "'";
            }, $grain_distribution)); ?>],
            datasets: [{
                data: [<?php echo implode(',', array_column($grain_distribution, 'quantity')); ?>],
                backgroundColor: [
                    '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b',
                    '#5a5c69', '#858796', '#f8f9fc', '#3a3b45'
                ]
            }]
        },
        options: {
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>