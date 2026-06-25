<?php
require_once '../includes/config.php';
if (!isAdminLoggedIn()) { header('Location: login.php'); exit(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    $msgId = (int)$_POST['message_id'];
    $reply = clean($conn, $_POST['reply'] ?? '');
    $row   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT userId, name FROM contact_messages WHERE messageId=$msgId"));
    if ($row && !empty($reply)) {
        $conn->query("UPDATE contact_messages SET status='resolved' WHERE messageId=$msgId");
        // If the sender has an account, message them in-platform too
        if ($row['userId']) {
            $msg = "📩 Support reply regarding your enquiry: $reply";
            $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp) VALUES (0,{$row['userId']},'$msg',NOW())");
        }
    }
}

$viewId = (int)($_GET['view'] ?? 0);
$detail = $viewId ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM contact_messages WHERE messageId=$viewId")) : null;

$allMessages = mysqli_query($conn, "SELECT * FROM contact_messages ORDER BY submittedAt DESC");
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Manage Messages</title><link rel="stylesheet" href="../css/style.css">
<style>body{margin:0;font-family:Calibri;background:#F1F5F9}.main{padding:28px;max-width:900px}
.card{background:#fff;border-radius:12px;padding:22px;margin-bottom:18px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
table{width:100%;border-collapse:collapse;font-size:.85rem}th{background:#F8FAFC;padding:10px;text-align:left;border-bottom:2px solid #E5E7EB}
td{padding:10px;border-bottom:1px solid #F1F5F9}</style></head>
<body><div class="main">
<a href="index.php" style="color:#FF6B35;font-size:.85rem">← Back to Dashboard</a>
<h1 style="color:#1A1A2E">📩 Contact Messages</h1>

<?php if ($detail): ?>
<div class="card">
    <p><strong>From:</strong> <?php echo htmlspecialchars($detail['name']); ?></p>
    <p><strong>Phone:</strong> <?php echo htmlspecialchars($detail['phone']); ?></p>
    <p><strong>Subject:</strong> <?php echo htmlspecialchars($detail['subject']); ?></p>
    <p><strong>Date:</strong> <?php echo formatDate($detail['submittedAt']); ?></p>
    <hr>
    <p><strong>Full Message:</strong></p>
    <p style="background:#F9FAFB;padding:14px;border-radius:8px"><?php echo nl2br(htmlspecialchars($detail['message'])); ?></p>
</div>
<div class="card">
    <h3>Send Reply</h3>
    <form method="POST">
        <input type="hidden" name="message_id" value="<?php echo $detail['messageId']; ?>">
        <textarea name="reply" rows="3" class="form-control" style="width:100%;margin-bottom:10px" placeholder="Type your response..."></textarea>
        <button name="send_reply" class="btn" style="background:#3B82F6;color:#fff;border:none;padding:10px 18px;border-radius:8px">Send Reply</button>
    </form>
    <p style="font-size:.78rem;color:#6B7280;margin-top:8px">If this person has an account, the reply is also delivered to their in-platform Messages inbox.</p>
</div>
<a href="manage-messages.php" style="color:#6B7280">← Back to all messages</a>
<?php else: ?>
<div class="card">
<table><thead><tr><th>Name</th><th>Subject</th><th>Status</th><th>Date</th><th>Action</th></tr></thead><tbody>
<?php if ($allMessages && mysqli_num_rows($allMessages)>0): while($m=mysqli_fetch_assoc($allMessages)): ?>
<tr>
<td><?php echo htmlspecialchars($m['name']); ?></td>
<td><?php echo htmlspecialchars($m['subject']); ?></td>
<td><?php echo ucfirst($m['status']); ?></td>
<td><?php echo formatDate($m['submittedAt']); ?></td>
<td><a href="manage-messages.php?view=<?php echo $m['messageId']; ?>" style="color:#3B82F6">View & Reply →</a></td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="5" style="text-align:center;color:#9CA3AF;padding:20px">No messages yet.</td></tr>
<?php endif; ?>
</tbody></table>
</div>
<?php endif; ?>
</div></body></html>