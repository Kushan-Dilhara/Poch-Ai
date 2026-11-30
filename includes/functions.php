<?php
// ---------------------------------------------------------------
// Common functions
// Small helper functions used by every page.
// ---------------------------------------------------------------
// Start the session once so we can remember who is logged in
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Escape text before printing it, so HTML or script typed by a user cannot run (stops XSS)
function esc($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, 'UTF-8');
}

// Show an amount in Sri Lankan Rupees, e.g. Rs. 150,000.00
function money($amount)
{
    return "Rs. " . number_format((float)$amount, 2);
}

// Only let users with the right role open a page. Others go to login or home.
function check_role($role)
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }
    if ($_SESSION['role'] != $role) {
        header("Location: ../index.php");
        exit();
    }
}

// Save a message in the session so it can be shown after a redirect
function set_message($text, $type = "success")
{
    $_SESSION['message'] = $text;
    $_SESSION['message_type'] = $type;
}

// Show the saved message once, then remove it
function show_message()
{
    if (isset($_SESSION['message'])) {
        echo '<div class="alert alert-' . $_SESSION['message_type'] . '">' . esc($_SESSION['message']) . '</div>';
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}

// Coloured label for a status, e.g. Open, Completed, Suspended
function status_badge($status)
{
    $class = strtolower(str_replace(" ", "-", $status));
    return '<span class="badge badge-' . $class . '">' . esc($status) . '</span>';
}

// Turn a rating like 4.5 into stars
function stars($rating)
{
    $rating = (float)$rating;
    if ($rating == 0) {
        return '<span class="muted">No reviews</span>';
    }
    $full = round($rating);
    return '<span class="stars">' . str_repeat("&#9733;", $full) . str_repeat("&#9734;", 5 - $full) . '</span> ' . number_format($rating, 1);
}

// Run a stored procedure with a prepared statement and return all rows.
function call_procedure($conn, $sql, $types = "", $params = [])
{
    $stmt = $conn->prepare($sql);
    if ($types != "") {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    // A CALL returns an extra empty result, so we clear it before the next query
    while ($stmt->more_results()) {
        $stmt->next_result();
    }
    $stmt->close();
    return $rows;
}
?>
