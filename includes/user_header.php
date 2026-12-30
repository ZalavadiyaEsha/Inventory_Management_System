<?php
// user_header.php
$current_page = ucfirst(str_replace('.php', '', basename($_SERVER['PHP_SELF'])));
if($current_page == 'Dashboard') { $current_page = 'Dashboard'; }
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';
$initial = strtoupper(substr($username, 0, 1));
?>
<header class="user-top-header" style="margin-left: 260px; width: calc(100% - 260px); position: fixed; top: 0; left: 0; height: 75px; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255, 255, 255, 0.08); display: flex; align-items: center; justify-content: space-between; padding: 0 2.5rem; z-index: 99; box-sizing: border-box;">
    
    <!-- Breadcrumbs -->
    <div style="display: flex; align-items: center; gap: 0.75rem; color: #94a3b8; font-size: 0.9rem; font-weight: 500;">
        <div style="display: flex; align-items: center; gap: 0.5rem; color: #94a3b8;">
            <i class="fa-solid fa-house" style="font-size: 0.85rem;"></i>
            <span>User Console</span>
        </div>
        <i class="fa-solid fa-chevron-right" style="font-size: 0.65rem; color: #475569;"></i>
        <span style="color: #ffffff; font-weight: 600;"><?php echo $current_page; ?></span>
    </div>
    
    <!-- Right User Profile Badge -->
    <div style="display: flex; align-items: center; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.08); padding: 0.35rem 1rem 0.35rem 0.45rem; border-radius: 9999px;">
            <div style="width: 32px; height: 32px; background: var(--primary, #2563eb); color: white; font-weight: 700; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.4);">
                <?php echo $initial; ?>
            </div>
            <span style="font-size: 0.875rem; font-weight: 600; color: #ffffff; letter-spacing: -0.01em;">
                <?php echo htmlspecialchars($username); ?>
            </span>
        </div>
    </div>
</header>