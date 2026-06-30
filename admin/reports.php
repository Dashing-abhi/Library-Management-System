<?php
$page_title = 'Reports';
require_once '../includes/header.php';
requireLogin();

// Get report type
$report_type = isset($_GET['type']) ? cleanInput($_GET['type']) : 'issued';

// Handle date filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Get reports based on type
switch ($report_type) {
    case 'issued':
        $stmt = $database->prepare("
            SELECT ib.*, b.title, b.author, s.name as student_name, s.email as student_email 
            FROM issued_books ib 
            LEFT JOIN books b ON ib.book_id = b.id 
            LEFT JOIN students s ON ib.student_id = s.id 
            WHERE ib.status = 'issued' 
            AND ib.issue_date BETWEEN ? AND ?
            ORDER BY ib.issue_date DESC
        ");
        $stmt->bind_param("ss", $start_date, $end_date);
        $report_title = 'Issued Books Report';
        break;
        
    case 'returned':
        $stmt = $database->prepare("
            SELECT ib.*, b.title, b.author, s.name as student_name, s.email as student_email 
            FROM issued_books ib 
            LEFT JOIN books b ON ib.book_id = b.id 
            LEFT JOIN students s ON ib.student_id = s.id 
            WHERE ib.status = 'returned' 
            AND ib.returned_at BETWEEN ? AND ?
            ORDER BY ib.returned_at DESC
        ");
        $stmt->bind_param("ss", $start_date, $end_date);
        $report_title = 'Returned Books Report';
        break;
        
    case 'overdue':
        $stmt = $database->prepare("
            SELECT ib.*, b.title, b.author, s.name as student_name, s.email as student_email,
                   DATEDIFF(CURDATE(), ib.return_date) as days_overdue
            FROM issued_books ib 
            LEFT JOIN books b ON ib.book_id = b.id 
            LEFT JOIN students s ON ib.student_id = s.id 
            WHERE ib.status = 'issued' 
            AND ib.return_date < CURDATE()
            ORDER BY ib.return_date ASC
        ");
        $report_title = 'Overdue Books Report';
        break;
        
    default:
        $stmt = $database->prepare("
            SELECT ib.*, b.title, b.author, s.name as student_name, s.email as student_email 
            FROM issued_books ib 
            LEFT JOIN books b ON ib.book_id = b.id 
            LEFT JOIN students s ON ib.student_id = s.id 
            WHERE ib.status = 'issued' 
            AND ib.issue_date BETWEEN ? AND ?
            ORDER BY ib.issue_date DESC
        ");
        $stmt->bind_param("ss", $start_date, $end_date);
        $report_title = 'Issued Books Report';
}

$stmt->execute();
$report_data = $stmt->get_result();

// Get summary statistics
$total_issued = $database->query("SELECT COUNT(*) as count FROM issued_books WHERE status = 'issued'")->fetch_assoc()['count'];
$total_returned = $database->query("SELECT COUNT(*) as count FROM issued_books WHERE status = 'returned'")->fetch_assoc()['count'];
$total_overdue = $database->query("SELECT COUNT(*) as count FROM issued_books WHERE status = 'issued' AND return_date < CURDATE()")->fetch_assoc()['count'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-file-earmark-text me-2"></i>Reports</h2>
    <div class="btn-group" role="group">
        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-download me-2"></i>Export
        </button>
        <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="#" onclick="printReport()">
                <i class="bi bi-printer me-2"></i>Print Report
            </a></li>
            <li><a class="dropdown-item" href="#" onclick="exportCSV()">
                <i class="bi bi-file-earmark-csv me-2"></i>Export to CSV
            </a></li>
        </ul>
    </div>
</div>

<!-- Report Type Tabs -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?php echo $report_type == 'issued' ? 'active' : ''; ?>" 
                   href="?type=issued&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>">
                    <i class="bi bi-box-arrow-right me-2"></i>Issued Books
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $report_type == 'returned' ? 'active' : ''; ?>" 
                   href="?type=returned&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>">
                    <i class="bi bi-box-arrow-in-left me-2"></i>Returned Books
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $report_type == 'overdue' ? 'active' : ''; ?>" 
                   href="?type=overdue">
                    <i class="bi bi-exclamation-triangle me-2"></i>Overdue Books
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <!-- Date Filter (for issued and returned reports) -->
        <?php if ($report_type != 'overdue'): ?>
        <form method="GET" action="" class="mb-4">
            <input type="hidden" name="type" value="<?php echo $report_type; ?>">
            <div class="row align-items-end">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" 
                           value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" 
                           value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel me-2"></i>Filter
                    </button>
                </div>
                <div class="col-md-3">
                    <a href="?type=<?php echo $report_type; ?>" class="btn btn-secondary w-100">
                        <i class="bi bi-arrow-clockwise me-2"></i>Reset
                    </a>
                </div>
            </div>
        </form>
        <?php endif; ?>
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card border-left-info shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                    Currently Issued
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?php echo $total_issued; ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-box-arrow-right fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Total Returned
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?php echo $total_returned; ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-box-arrow-in-left fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card border-left-warning shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    Overdue Books
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?php echo $total_overdue; ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-exclamation-triangle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Report Table -->
        <h5 class="mb-3"><?php echo $report_title; ?></h5>
        
        <?php if ($report_data->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="reportTable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th>Student Name</th>
                            <th>Student Email</th>
                            <?php if ($report_type == 'issued'): ?>
                                <th>Issue Date</th>
                                <th>Return Date</th>
                            <?php elseif ($report_type == 'returned'): ?>
                                <th>Issue Date</th>
                                <th>Return Date</th>
                                <th>Returned On</th>
                            <?php elseif ($report_type == 'overdue'): ?>
                                <th>Issue Date</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $report_data->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['author']); ?></td>
                                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['student_email']); ?></td>
                                
                                <?php if ($report_type == 'issued'): ?>
                                    <td><?php echo formatDate($row['issue_date']); ?></td>
                                    <td><?php echo formatDate($row['return_date']); ?></td>
                                    
                                <?php elseif ($report_type == 'returned'): ?>
                                    <td><?php echo formatDate($row['issue_date']); ?></td>
                                    <td><?php echo formatDate($row['return_date']); ?></td>
                                    <td><?php echo formatDateTime($row['returned_at']); ?></td>
                                    
                                <?php elseif ($report_type == 'overdue'): ?>
                                    <td><?php echo formatDate($row['issue_date']); ?></td>
                                    <td><?php echo formatDate($row['return_date']); ?></td>
                                    <td>
                                        <span class="badge bg-danger">
                                            <?php echo $row['days_overdue']; ?> days
                                        </span>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="alert alert-info mt-3">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Total Records:</strong> <?php echo $report_data->num_rows; ?>
                <?php if ($report_type != 'overdue'): ?>
                    | <strong>Period:</strong> <?php echo formatDate($start_date); ?> to <?php echo formatDate($end_date); ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-file-earmark-text text-muted fs-1"></i>
                <h5 class="mt-3 text-muted">No records found</h5>
                <p class="text-muted">
                    No records match the selected criteria for this report.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function printReport() {
    window.print();
}

function exportCSV() {
    let table = document.getElementById('reportTable');
    let rows = table.getElementsByTagName('tr');
    let csv = [];
    
    // Get headers
    let headers = [];
    let headerCells = rows[0].getElementsByTagName('th');
    for (let i = 0; i < headerCells.length; i++) {
        headers.push(headerCells[i].innerText);
    }
    csv.push(headers.join(','));
    
    // Get data rows
    for (let i = 1; i < rows.length; i++) {
        let cells = rows[i].getElementsByTagName('td');
        let rowData = [];
        for (let j = 0; j < cells.length; j++) {
            rowData.push('"' + cells[j].innerText + '"');
        }
        csv.push(rowData.join(','));
    }
    
    // Create download link
    let csvContent = csv.join('\n');
    let blob = new Blob([csvContent], { type: 'text/csv' });
    let url = window.URL.createObjectURL(blob);
    let a = document.createElement('a');
    a.setAttribute('hidden', '');
    a.setAttribute('href', url);
    a.setAttribute('download', '<?php echo $report_type; ?>_books_report.csv');
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}
</script>

<style>
@media print {
    .btn-group, .nav-tabs, .card-header-tabs, .alert {
        display: none !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    
    .table {
        font-size: 12px;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
