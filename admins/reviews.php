<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle review actions (approve/reject/delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['review_id'])) {
        $review_id = $_POST['review_id'];
        $action = $_POST['action'];
        
        try {
            if ($action === 'approve') {
                $stmt = $db->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?");
                $stmt->execute([$review_id]);
                $message = "Review approved successfully!";
            } elseif ($action === 'reject') {
                $stmt = $db->prepare("UPDATE reviews SET status = 'rejected' WHERE id = ?");
                $stmt->execute([$review_id]);
                $message = "Review rejected successfully!";
            } elseif ($action === 'delete') {
                $stmt = $db->prepare("DELETE FROM reviews WHERE id = ?");
                $stmt->execute([$review_id]);
                $message = "Review deleted successfully!";
            }
            
            // Set success message in session
            $_SESSION['admin_message'] = $message;
            $_SESSION['message_type'] = 'success';
            
        } catch (PDOException $e) {
            $_SESSION['admin_message'] = "Error processing review: " . $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
        
        // Redirect to avoid form resubmission
        header("Location: reviews.php");
        exit;
    }
}

// Get review statistics
$pending_reviews_count = $db->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
$approved_reviews_count = $db->query("SELECT COUNT(*) FROM reviews WHERE status = 'approved'")->fetchColumn();
$rejected_reviews_count = $db->query("SELECT COUNT(*) FROM reviews WHERE status = 'rejected'")->fetchColumn();
$total_reviews_count = $db->query("SELECT COUNT(*) FROM reviews")->fetchColumn();

// Get all reviews with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get filter status
$status_filter = $_GET['status'] ?? 'all';

// Build query based on filter
if ($status_filter !== 'all') {
    $where_clause = "WHERE r.status = :status";
    $reviews_query = "
        SELECT r.*, u.email as user_email 
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        $where_clause
        ORDER BY r.created_at DESC 
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $db->prepare($reviews_query);
    $stmt->bindValue(':status', $status_filter, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    // Count query
    $count_query = "SELECT COUNT(*) FROM reviews r $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->bindValue(':status', $status_filter, PDO::PARAM_STR);
    $count_stmt->execute();
} else {
    $reviews_query = "
        SELECT r.*, u.email as user_email 
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        ORDER BY r.created_at DESC 
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $db->prepare($reviews_query);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    // Count query
    $count_query = "SELECT COUNT(*) FROM reviews";
    $count_stmt = $db->query($count_query);
}

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_reviews = $count_stmt->fetchColumn();
$total_pages = ceil($total_reviews / $limit);

// Check for messages
$admin_message = $_SESSION['admin_message'] ?? '';
$message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['admin_message']);
unset($_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reviews - Floral Bloom Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #8e44ad;
            --primary-light: #9b59b6;
            --secondary: #27ae60;
            --secondary-light: #2ecc71;
            --accent: #e84393;
            --accent-light: #fd79a8;
            --light: #f8f9fa;
            --light-alt: #f1f2f6;
            --dark: #2d3436;
            --dark-light: #636e72;
            --success: #00b894;
            --warning: #fdcb6e;
            --danger: #e17055;
            --info: #0984e3;
            --border: #dfe6e9;
            --sidebar-width: 280px;
            --transition: all 0.3s ease;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e7ec 100%);
            color: var(--dark);
            min-height: 100vh;
            line-height: 1.6;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar { 
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            padding: 0;
            box-shadow: var(--shadow);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }
        
        .brand-section { 
            padding: 30px 25px;
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
            backdrop-filter: blur(10px);
        }
        
        .brand-section h1 { 
            font-size: 1.8rem;
            margin-bottom: 5px;
            color: white;
            font-weight: 700;
        }
        
        .nav-section { 
            padding: 20px 0;
        }
        
        .nav-item { 
            margin: 8px 15px;
            border-radius: 12px;
            overflow: hidden;
            transition: var(--transition);
        }
        
        .nav-item.active { 
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .nav-link { 
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .nav-link:hover { 
            background: rgba(255, 255, 255, 0.1);
        }
        
        .nav-link i { 
            width: 25px;
            font-size: 1.1rem;
            margin-right: 12px;
        }
        
        /* Main Content */
        .main-content { 
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
        }
        
        .header { 
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title { 
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: var(--light);
            padding: 12px 20px;
            border-radius: 12px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-light) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            font-weight: 600;
        }
        
        /* Stats Grid */
        .stats-grid { 
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card { 
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            text-align: center;
            border-left: 4px solid var(--primary);
        }
        
        .stat-card:nth-child(2) { border-left-color: var(--warning); }
        .stat-card:nth-child(3) { border-left-color: var(--success); }
        .stat-card:nth-child(4) { border-left-color: var(--danger); }
        
        .stat-number { 
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-card:nth-child(2) .stat-number { color: var(--warning); }
        .stat-card:nth-child(3) .stat-number { color: var(--success); }
        .stat-card:nth-child(4) .stat-number { color: var(--danger); }
        
        .stat-label { 
            color: var(--dark-light);
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        /* Filters */
        .filters {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .filter-select {
            padding: 8px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
            color: var(--dark);
        }
        
        /* Reviews Table */
        .reviews-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        table { 
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td { 
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--light);
        }
        
        th { 
            background: var(--light);
            font-weight: 600;
            color: var(--primary);
        }
        
        .review-rating {
            color: #ffd700;
        }
        
        .review-comment {
            font-style: italic;
            color: var(--dark-light);
            max-width: 300px;
        }
        
        .status { 
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status.pending { 
            background: rgba(253, 203, 110, 0.2);
            color: #e17055;
        }
        
        .status.approved { 
            background: rgba(0, 184, 148, 0.2);
            color: #00b894;
        }
        
        .status.rejected { 
            background: rgba(225, 112, 85, 0.2);
            color: #e17055;
        }
        
        .review-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-approve {
            background: var(--success);
            color: white;
        }
        
        .btn-reject {
            background: var(--warning);
            color: var(--dark);
        }
        
        .btn-delete {
            background: var(--danger);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        
        .page-link {
            padding: 8px 15px;
            border: 1px solid var(--border);
            border-radius: 6px;
            text-decoration: none;
            color: var(--dark);
            transition: var(--transition);
        }
        
        .page-link.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .page-link:hover {
            background: var(--light);
        }
        
        .admin-message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-message.success {
            background: rgba(0, 184, 148, 0.1);
            color: #00b894;
            border: 1px solid rgba(0, 184, 148, 0.3);
        }
        
        .admin-message.error {
            background: rgba(225, 112, 85, 0.1);
            color: #e17055;
            border: 1px solid rgba(225, 112, 85, 0.3);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--dark-light);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--border);
            margin-bottom: 15px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filters {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .review-actions {
                flex-direction: column;
            }
            
            table {
                font-size: 0.8rem;
            }
            
            th, td {
                padding: 10px 8px;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="brand-section">
                <h1>Floral Bloom</h1>
                <p>Admin Panel</p>
            </div>
            
            <nav class="nav-section">
                <div class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="products.php" class="nav-link">
                        <i class="fas fa-leaf"></i>
                        <span>Products</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="categories.php" class="nav-link">
                        <i class="fas fa-tags"></i>
                        <span>Categories</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="orders.php" class="nav-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="users.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </div>
                
                <div class="nav-item active">
                    <a href="reviews.php" class="nav-link">
                        <i class="fas fa-star"></i>
                        <span>Reviews</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="profile.php" class="nav-link">
                        <i class="fas fa-user"></i>
                        <span>My Profile</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="../logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <div>
                    <h1 class="page-title">
                        <i class="fas fa-star"></i>
                        Manage Customer Reviews
                    </h1>
                    <p>Approve, reject, or delete customer reviews</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 2)); ?>
                    </div>
                    <div>
                        <strong><?php echo $_SESSION['user_name']; ?></strong>
                        <p style="font-size: 0.8rem; color: var(--dark-light);">Administrator</p>
                    </div>
                </div>
            </div>

            <!-- Admin Messages -->
            <?php if (!empty($admin_message)): ?>
                <div class="admin-message <?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $admin_message; ?>
                </div>
            <?php endif; ?>

            <!-- Review Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_reviews_count; ?></div>
                    <div class="stat-label">Total Reviews</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $pending_reviews_count; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $approved_reviews_count; ?></div>
                    <div class="stat-label">Approved</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $rejected_reviews_count; ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters">
                <label><strong>Filter by Status:</strong></label>
                <select class="filter-select" onchange="window.location.href='reviews.php?status=' + this.value">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Reviews</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>

            <!-- Reviews Table -->
            <div class="reviews-table">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Rating</th>
                            <th>Review</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reviews)): ?>
                            <tr>
                                <td colspan="6" class="empty-state">
                                    <i class="fas fa-star"></i>
                                    <p>No reviews found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($review['user_name']); ?></strong><br>
                                    <small style="color: var(--dark-light);"><?php echo $review['user_email']; ?></small>
                                </td>
                                <td>
                                    <div class="review-rating">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $review['rating']) {
                                                echo '<i class="fas fa-star"></i>';
                                            } else {
                                                echo '<i class="far fa-star"></i>';
                                            }
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="review-comment">
                                        "<?php echo htmlspecialchars($review['comment']); ?>"
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('M j, Y g:i A', strtotime($review['created_at'])); ?>
                                </td>
                                <td>
                                    <span class="status <?php echo $review['status']; ?>">
                                        <?php echo ucfirst($review['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="review-actions">
                                        <?php if ($review['status'] === 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-approve" onclick="return confirm('Approve this review?')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-reject" onclick="return confirm('Reject this review?')">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-delete" onclick="return confirm('Delete this review permanently?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="reviews.php?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>" 
                       class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>