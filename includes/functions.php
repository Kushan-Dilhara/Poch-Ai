<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function esc($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, 'UTF-8');
}

function money($amount)
{
    return "$" . number_format((float)$amount, 2);
}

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

function set_message($text, $type = "success")
{
    $_SESSION['message'] = $text;
    $_SESSION['message_type'] = $type;
}

function show_message()
{
    if (isset($_SESSION['message'])) {
        echo '<div class="alert alert-' . $_SESSION['message_type'] . '">' . esc($_SESSION['message']) . '</div>';
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}

function status_badge($status)
{
    $class = strtolower(str_replace(" ", "-", $status));
    return '<span class="badge badge-' . $class . '">' . esc($status) . '</span>';
}

function stars($rating)
{
    $rating = (float)$rating;
    if ($rating == 0) {
        return '<span class="muted">No reviews</span>';
    }
    $full = round($rating);
    return '<span class="stars">' . str_repeat("&#9733;", $full) . str_repeat("&#9734;", 5 - $full) . '</span> ' . number_format($rating, 1);
}

function call_procedure($conn, $sql, $types = "", $params = [])
{
    $stmt = $conn->prepare($sql);
    if ($types != "") {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    while ($stmt->more_results()) {
        $stmt->next_result();
    }
    $stmt->close();
    return $rows;
}
?>
