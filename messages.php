<?php
require_once 'includes/config.php';

if (!isLoggedIn()) redirect('login.php');

$pageTitle = 'Messages';
$userId    = (int)$_SESSION['userId'];

// Send a message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiverId = (int)$_POST['receiver_id'];
    $content    = mysqli_real_escape_string($conn, trim($_POST['content'] ?? ''));
    $productId  = (int)($_POST['product_id'] ?? 0);

    if ($receiverId > 0 && !empty($content)) {
        if ($productId > 0) {
            $conn->query("INSERT INTO messages (senderId,receiverId,productId,content,timestamp)
                          VALUES ($userId,$receiverId,$productId,'$content',NOW())");
        } else {
            $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp)
                          VALUES ($userId,$receiverId,'$content',NOW())");
        }
    }
    // Redirect back to same conversation to prevent form resubmission
    $back = 'messages.php?with=' . $receiverId;
    if ($productId) $back .= '&product=' . $productId;
    redirect($back);
}

// Get all unique conversation partners for this user
// Fixed query - no subquery alias issue
$conversationsResult = mysqli_query($conn, "
    SELECT
        u.userId,
        u.name,
        u.shop_name,
        (SELECT content FROM messages
         WHERE (senderId=$userId AND receiverId=u.userId)
            OR (senderId=u.userId AND receiverId=$userId)
         ORDER BY timestamp DESC LIMIT 1) AS lastMessage,
        (SELECT timestamp FROM messages
         WHERE (senderId=$userId AND receiverId=u.userId)
            OR (senderId=u.userId AND receiverId=$userId)
         ORDER BY timestamp DESC LIMIT 1) AS lastTime,
        (SELECT COUNT(*) FROM messages
         WHERE senderId=u.userId AND receiverId=$userId AND isRead=0) AS unreadCount
    FROM users u
    WHERE u.userId IN (
        SELECT DISTINCT
            CASE WHEN senderId=$userId THEN receiverId ELSE senderId END
        FROM messages
        WHERE senderId=$userId OR receiverId=$userId
    )
    ORDER BY lastTime DESC
");

// Active conversation
$activeId      = (int)($_GET['with']    ?? 0);
$activeProduct = (int)($_GET['product'] ?? 0);

$activeMessages = null;
$activeUser     = null;
$activeProductData = null;

if ($activeId > 0) {
    // Mark messages from this user as read
    $conn->query("UPDATE messages SET isRead=1
                  WHERE senderId=$activeId AND receiverId=$userId");

    // Get messages in this conversation
    $activeMessages = mysqli_query($conn, "
    SELECT m.*,
           CASE
               WHEN m.senderId = 0 THEN 'Kasi Connect Support'
               ELSE u.name
           END AS senderName
    FROM messages m
    LEFT JOIN users u ON m.senderId = u.userId
    WHERE (m.senderId=$userId AND m.receiverId=$activeId)
       OR (m.senderId=$activeId AND m.receiverId=$userId)
       OR (m.senderId=0 AND (m.receiverId=$userId OR m.receiverId=$activeId))
    ORDER BY m.timestamp ASC
");

    // Get the other user
    $ustmt = $conn->prepare("SELECT userId, name, shop_name, city, role FROM users WHERE userId=?");
    $ustmt->bind_param("i", $activeId);
    $ustmt->execute();
    $activeUser = $ustmt->get_result()->fetch_assoc();

    // Get product reference if provided
    if ($activeProduct > 0) {
        $pstmt = $conn->prepare("SELECT productId, title, price, images FROM products WHERE productId=?");
        $pstmt->bind_param("i", $activeProduct);
        $pstmt->execute();
        $activeProductData = $pstmt->get_result()->fetch_assoc();
    }
}

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>💬 Messages</h1>
    </div>
</div>

<div class="container" style="padding:32px 20px">
    <div class="messages-layout" style="border-radius:var(--radius-lg);box-shadow:var(--shadow);background:#fff">

        <!-- Conversations List (left) -->
        <div class="conv-list" style="border-right:1px solid var(--border);background:#fff">
            <div style="padding:16px;border-bottom:1px solid var(--border)">
                <h4 style="font-size:.9rem;color:var(--secondary)">Conversations</h4>
            </div>

            <?php if ($conversationsResult && mysqli_num_rows($conversationsResult) > 0):
                while ($conv = mysqli_fetch_assoc($conversationsResult)):
            ?>
            <a href="messages.php?with=<?php echo $conv['userId']; ?>"
               style="display:block;padding:14px 16px;border-bottom:1px solid var(--border);text-decoration:none;background:<?php echo $activeId===$conv['userId']?'rgba(255,107,53,.05)':'#fff'; ?>;transition:background .2s"
               onmouseover="this.style.background='rgba(255,107,53,.05)'"
               onmouseout="this.style.background='<?php echo $activeId===$conv['userId']?'rgba(255,107,53,.05)':'#fff'; ?>'">
                <div style="display:flex;justify-content:space-between;align-items:start">
                    <strong style="font-size:.875rem;color:var(--secondary)">
                        <?php echo htmlspecialchars($conv['shop_name'] ?: $conv['name']); ?>
                        <?php if ($conv['unreadCount'] > 0): ?>
                        <span style="background:var(--primary);color:#fff;font-size:.65rem;padding:2px 6px;border-radius:50px;margin-left:4px">
                            <?php echo $conv['unreadCount']; ?>
                        </span>
                        <?php endif; ?>
                    </strong>
                    <small style="color:var(--muted);font-size:.7rem;flex-shrink:0;margin-left:8px">
                        <?php echo $conv['lastTime'] ? date('H:i', strtotime($conv['lastTime'])) : ''; ?>
                    </small>
                </div>
                <p style="font-size:.78rem;color:var(--muted);margin-top:2px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:200px">
                    <?php echo htmlspecialchars(mb_substr($conv['lastMessage'] ?? '', 0, 50)); ?>
                </p>
            </a>
            <?php endwhile; else: ?>
            <div style="padding:24px;text-align:center;color:var(--muted);font-size:.85rem">
                <p style="margin-bottom:8px">No conversations yet</p>
                <a href="products.php" style="color:var(--primary)">Browse products</a> and
                message a seller to get started!
            </div>
            <?php endif; ?>
        </div>

        <!-- Chat Area (right) -->
        <div class="chat-area" style="display:flex;flex-direction:column;background:#fff">

            <?php if ($activeId > 0 && $activeUser): ?>

            <!-- Chat Header -->
            <div style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;flex-shrink:0">
                <div style="width:38px;height:38px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700">
                    <?php echo mb_substr($activeUser['name'], 0, 1); ?>
                </div>
                <div>
                    <strong style="font-size:.95rem"><?php echo htmlspecialchars($activeUser['shop_name'] ?: $activeUser['name']); ?></strong>
                    <p style="font-size:.75rem;color:var(--muted)"><?php echo getCityName($activeUser['city'] ?? 'johannesburg'); ?></p>
                </div>
            </div>

            <!-- Product Reference Banner -->
            <?php if ($activeProductData): ?>
            <div style="padding:10px 18px;background:rgba(255,107,53,.06);border-bottom:1px solid var(--border);font-size:.82rem;display:flex;align-items:center;gap:10px">
                <span style="color:var(--muted)">Re:</span>
                <strong><?php echo htmlspecialchars($activeProductData['title']); ?></strong>
                <span style="color:var(--primary)"><?php echo formatPrice($activeProductData['price']); ?></span>
                <a href="product.php?id=<?php echo $activeProductData['productId']; ?>"
                   style="color:var(--primary);font-size:.75rem;margin-left:auto">View Product →</a>
            </div>
            <?php endif; ?>

            <!-- Messages -->
            <div class="chat-msgs" id="chatMsgs"
                 style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:10px;min-height:300px;max-height:400px">

                <?php if ($activeMessages && mysqli_num_rows($activeMessages) > 0):
                    while ($msg = mysqli_fetch_assoc($activeMessages)):
    $isSent   = (int)$msg['senderId'] === $userId;
    $isSystem = (int)$msg['senderId'] === 0;
    $senderLabel = $isSystem ? 'Kasi Connect Support' : $msg['senderName'];
?>
<div style="max-width:70%;align-self:<?php echo $isSent?'flex-end':'flex-start'; ?>">
    <?php if (!$isSent): ?>
    <div style="font-size:.7rem;color:var(--muted);margin-bottom:2px;<?php echo $isSystem ? 'font-weight:600;color:var(--primary);' : ''; ?>">
        <?php echo htmlspecialchars($senderLabel); ?>
    </div>
    <?php endif; ?>
    <div style="padding:10px 15px;border-radius:<?php echo $isSent?'16px 16px 4px 16px':'16px 16px 16px 4px'; ?>;background:<?php echo $isSystem ? '#FEF3C7' : ($isSent ? 'var(--primary)' : 'var(--light)'); ?>;color:<?php echo $isSystem ? '#92400E' : ($isSent ? '#fff' : 'var(--text)'); ?>;font-size:.875rem;line-height:1.5">
        <?php echo nl2br(htmlspecialchars($msg['content'])); ?>
    </div>
    <div style="font-size:.68rem;color:var(--muted);margin-top:3px;text-align:<?php echo $isSent?'right':'left'; ?>">
        <?php echo date('H:i · d M', strtotime($msg['timestamp'])); ?>
    </div>
</div>
<?php endwhile; ?>
                else: ?>
                <div style="text-align:center;color:var(--muted);padding:40px 0">
                    <p style="font-size:1.5rem;margin-bottom:8px">💬</p>
                    <p>No messages yet. Send the first message!</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Message Input -->
            <form method="POST" style="padding:14px 18px;border-top:1px solid var(--border);display:flex;gap:10px;flex-shrink:0">
                <input type="hidden" name="receiver_id" value="<?php echo $activeId; ?>">
                <?php if ($activeProduct): ?>
                <input type="hidden" name="product_id" value="<?php echo $activeProduct; ?>">
                <?php endif; ?>
                <input type="text" name="content"
                       class="form-control"
                       placeholder="Type a message..."
                       required
                       autocomplete="off"
                       id="msgInput"
                       style="border-radius:50px;flex:1">
                <button type="submit" name="send_message"
                        style="background:var(--primary);color:#fff;border:none;padding:10px 20px;border-radius:50px;cursor:pointer;font-weight:600;transition:.2s;flex-shrink:0"
                        onmouseover="this.style.background='var(--primary-dark)'"
                        onmouseout="this.style.background='var(--primary)'">
                    Send ➤
                </button>
            </form>

            <?php else: ?>

            <!-- No conversation selected -->
            <div style="flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;color:var(--muted);padding:40px">
                <span style="font-size:3rem;margin-bottom:16px">💬</span>
                <h3 style="margin-bottom:8px;color:var(--secondary)">Your Messages</h3>
                <p style="text-align:center;max-width:300px">
                    Select a conversation from the list, or visit a product page and click
                    "Message Seller" to start a new conversation.
                </p>
                <a href="products.php" class="btn btn-primary" style="margin-top:20px">Browse Products</a>
            </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Auto-scroll chat to bottom
var chat = document.getElementById('chatMsgs');
if (chat) chat.scrollTop = chat.scrollHeight;

// Submit message on Enter key
var msgInput = document.getElementById('msgInput');
if (msgInput) {
    msgInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            this.closest('form').submit();
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>