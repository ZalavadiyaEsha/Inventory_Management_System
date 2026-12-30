<?php
session_start();

// Password changes are handled by the authenticated profile form.
if (isset($_SESSION['admin_id'])) {
    header('Location: profile.php');
} else {
    header('Location: login.php');
}
exit();
