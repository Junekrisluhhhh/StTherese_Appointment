<?php
if (!isset($role)) {
    $role = 'user';
}
include_once __DIR__ . '/db.php';

// Fetch announcements
$query = "SELECT id, title, message, CONCAT(start_date, ' - ', end_date) as schedule, status FROM announcements ORDER BY id DESC";
$result = mysqli_query($conn, $query);
$announcements = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $announcements[] = $row;
    }
}

// For admin actions
$admin_actions = [];
if ($role == 'admin') {
    $query = "SELECT admin_name, action, target, timestamp FROM admin_actions ORDER BY timestamp DESC LIMIT 10";
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $admin_actions[] = $row;
        }
    }
}
?>
<style>
/* Manage Announcement Overlay */
.manage-card-base {
    background: #fff;
    padding: 30px;
    border-radius: 20px;
    width: 90%;
    max-width: 1000px;
    position: relative;
    box-shadow: 15px 15px 0px rgba(0, 0, 0, 0.1);
}
.manage-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
.manage-table th {
    background: #f2f2f2;
    padding: 12px;
    text-align: center;
    font-weight: 900;
    font-size: 13px;
    border-bottom: 2px solid #ddd;
}
.manage-table td {
    padding: 15px;
    text-align: center;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}
/* The button at the bottom of the table */
.btn-go-to-add {
    background: #000;
    color: #fff;
    border: none;
    padding: 12px 25px;
    border-radius: 10px;
    font-weight: 900;
    cursor: pointer;
    margin-top: 20px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}
/* Announcement Overlay */
#announcementOverlay .card-base {
    width: 450px;
    background: #e3dec9;
    padding: 35px;
    border-radius: 30px;
    position: relative;
    box-shadow: 15px 15px 0px rgba(0, 0, 0, 0.2);
}
#announcementOverlay h2 {
    text-align: center;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 25px;
    color: #000;
}
#announcementOverlay .user-form-field {
    margin-bottom: 20px;
    font-family: 'Montserrat', sans-serif;
    text-align: left;
}
#announcementOverlay .user-form-field label {
    display: block;
    font-weight: 900;
    font-size: 14px;
    margin-bottom: 8px;
    color: #000;
}
#announcementOverlay .user-form-field input,
#announcementOverlay .user-form-field select,
#announcementOverlay .user-form-field textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 12px 20px;
    border: none;
    border-radius: 15px;
    font-size: 16px;
    background: #e7e4e4;
    display: block;
    margin-top: 5px;
}
#announcementOverlay .icon-input-wrap {
    position: relative;
    width: 100%;
}
#announcementOverlay .icon-input-wrap input {
    padding-right: 40px;
}
#announcementOverlay .eye-icon {
    position: absolute;
    top: 50%;
    right: 15px;
    transform: translateY(-50%);
    color: #666;
    pointer-events: auto;
    cursor: pointer;
}
#announcementOverlay .btn-add-user {
    background: #000;
    color: #fff;
    border: none;
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 900;
    font-size: 14px;
    cursor: pointer;
    text-transform: capitalize;
}
#announcementOverlay .close-btn {
    position: absolute;
    top: -10px;
    right: -10px;
    background: none;
    border: none;
    font-size: 35px;
    color: #ff3b30;
    cursor: pointer;
    transition: transform 0.2s;
}
#announcementOverlay .close-btn:hover {
    transform: scale(1.1);
}
/* Admin Actions Overlay */
#adminActionsOverlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    z-index: 6000;
    justify-content: center;
    align-items: center;
}
.admin-history-container {
    background: #fff;
    padding: 35px;
    border-radius: 20px;
    width: 85%;
    max-width: 1100px;
    max-height: 85vh;
    overflow-y: auto;
    position: relative;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
}
.admin-actions-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
    font-family: 'Montserrat', sans-serif;
}
.admin-actions-table th {
    background-color: #f8f8f8;
    padding: 18px 15px;
    text-transform: uppercase;
    font-weight: 900;
    letter-spacing: 1.5px;
    font-size: 13px;
    color: #333;
    border-bottom: 2px solid #eee;
}
.admin-actions-table td {
    padding: 20px 15px;
    border-bottom: 1px solid #f0f0f0;
    color: #444;
    font-size: 15px;
    line-height: 1.4;
    text-align: center;
}
.admin-actions-table tr:hover {
    background-color: #fcfcfc;
}
.admin-history-container h2 {
    text-align: center;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 3px;
    margin-bottom: 10px;
}
.admin-history-container .close-btn {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 30px;
    color: #ff3b30;
    cursor: pointer;
}
</style>
<?php if ($role == 'staff' || $role == 'admin' || $role == 'user'): ?>
<div id="manageAnnouncementOverlay" class="overlay-base">
    <div class="manage-card-base">
        <button class="close-btn" onclick="toggleOverlay('manageAnnouncementOverlay')">
            <i class="fa-solid fa-circle-xmark"></i>
        </button>
        
        <h2 style="text-align: center; font-weight: 900; letter-spacing: 2px;">MANAGE ANNOUNCEMENTS</h2>
        
        <table class="manage-table">
            <thead>
                <tr>
                    <th>TITLE</th>
                    <th>MESSAGE</th>
                    <th>SCHEDULE</th>
                    <th>STATUS</th>
                    <?php if ($role == 'staff'): ?>
                    <th>ACTIONS</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="manageAnnouncementTbody">
                <?php foreach ($announcements as $ann): ?>
                <tr data-announcement-id="<?php echo $ann['id']; ?>">
                    <td><?php echo htmlspecialchars($ann['title']); ?></td>
                    <td><?php echo htmlspecialchars($ann['message']); ?></td>
                    <td><?php echo htmlspecialchars($ann['schedule']); ?></td>
                    <td style="color: green; font-weight: bold;"><?php echo htmlspecialchars($ann['status']); ?></td>
                    <?php if ($role == 'staff'): ?>
                    <td>
                        <button style="border:none; background:none; cursor:pointer;" onclick="editAnnouncement(this)"><i class="fa-solid fa-pen-to-square"></i></button>
                        <button style="border:none; background:none; cursor:pointer; color:#d9534f; margin-left:8px;" onclick="deleteAnnouncement(this)"><i class="fa-solid fa-trash"></i></button>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if ($role == 'staff'): ?>
        <div style="text-align: center;">
            <button class="btn-go-to-add" onclick="switchToCreateAnnouncement()">
                <i class="fa-solid fa-plus"></i> ADD ANNOUNCEMENT
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<div id="announcementOverlay" class="overlay-base">
    <div class="card-base">
        <button class="close-btn" onclick="toggleOverlay('announcementOverlay')">
            <i class="fa-solid fa-circle-xmark"></i>
        </button>
        
        <h2 style="text-align: center; font-weight: 900; letter-spacing: 2px;">ADD ANNOUNCEMENT</h2>
        
        <form action="save_announcement.php" method="POST" id="announcementForm">
            <input type="hidden" name="announcement_id" id="announcement_id" value="0">
            <div class="user-form-field">
                <label for="announcement_title">Announcement Title</label>
                <input type="text" name="title" id="announcement_title" placeholder="Enter Title" required>
            </div>
            
            <div class="user-form-field">
                <label for="announcement_message">Announcement Text</label>
                <textarea name="message" id="announcement_message" rows="3" placeholder="Enter Message" style="width:100%; border-radius:15px; border:none; background:#e7e4e4; padding:10px;" required></textarea>
            </div>
            
            <div class="user-form-field">
                <label for="announcement_start">Start Date & Time</label>
                <div class="icon-input-wrap">
                    <input type="text" id="announcement_start" class="datetime-picker" name="start">
                    <i class="fa-solid fa-calendar-days eye-icon"></i>
                </div>
            </div>
            
            <div class="user-form-field">
                <label for="announcement_end">End Date & Time</label>
                <div class="icon-input-wrap">
                    <input type="text" id="announcement_end" class="datetime-picker" name="end">
                    <i class="fa-solid fa-calendar-days eye-icon"></i>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 10px;">
                <button type="submit" class="btn-add-user" style="width: 100%;">SAVE ANNOUNCEMENT</button>
            </div>
        </form>
    </div>
</div>
<?php if ($role == 'admin'): ?>
<div id="adminActionsOverlay" class="overlay" style="display: none;">
    <div class="overlay-content admin-history-container">
        <span class="close-btn" onclick="toggleAdminActions()">&times;</span>
        <h2 class="overlay-title">Recent Admin Actions</h2>
        
        <table class="admin-actions-table">
            <thead>
                <tr>
                    <th>Admin</th>
                    <th>Action</th>
                    <th>Target</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admin_actions as $action): ?>
                <tr>
                    <td><?php echo htmlspecialchars($action['admin_name']); ?></td>
                    <td><?php echo htmlspecialchars($action['action']); ?></td>
                    <td><?php echo htmlspecialchars($action['target']); ?></td>
                    <td><?php echo htmlspecialchars($action['timestamp']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<script>
function switchToCreateAnnouncement() {
    const manage = document.getElementById('manageAnnouncementOverlay');
    const add = document.getElementById('announcementOverlay');
    
    if (manage) manage.style.display = 'none';
    if (add) add.style.display = 'flex';
}
function editAnnouncement(button) {
    const row = button.closest('tr');
    if (!row) return;
    
    const title = row.children[0]?.textContent?.trim() || '';
    const message = row.children[1]?.textContent?.trim() || '';
    const schedule = row.children[2]?.textContent?.trim() || '';
    
    document.getElementById('announcement_id').value = row.dataset.announcementId || '0';
    document.getElementById('announcement_title').value = title;
    document.querySelector('#announcementOverlay textarea[name="message"]').value = message;
    document.querySelector('#announcementOverlay input[name="start"]').value = schedule.split(' - ')[0] || '';
    document.querySelector('#announcementOverlay input[name="end"]').value = schedule.split(' - ')[1] || '';
    
    const saveButton = document.querySelector('#announcementOverlay button[type="submit"]');
    if (saveButton) saveButton.textContent = 'UPDATE ANNOUNCEMENT';
    
    toggleOverlay('announcementOverlay');
}
function deleteAnnouncement(button) {
    const row = button.closest('tr');
    if (!row) return;
    if (!confirm('Are you sure you want to delete this announcement?')) return;
    
    const id = row.dataset.announcementId;
    fetch('delete_announcement.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id=' + id
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            row.remove();
        } else {
            alert('Error deleting announcement');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error deleting announcement');
    });
}
document.addEventListener('DOMContentLoaded', function() {
    const annForm = document.getElementById('announcementForm');
    if (!annForm) return;
    
    annForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const idInput = document.getElementById('announcement_id');
        const titleInput = document.getElementById('announcement_title');
        const messageInput = document.querySelector('#announcementOverlay textarea[name="message"]');
        const startInput = document.querySelector('#announcementOverlay input[name="start"]');
        const endInput = document.querySelector('#announcementOverlay input[name="end"]');

        const title = titleInput.value.trim();
        const message = messageInput.value.trim();
        const start = startInput.value.trim();
        const end = endInput.value.trim();

        if (!title || !message || !start || !end) {
            alert('Please fill in all announcement fields.');
            return;
        }

        const formData = new FormData();
        formData.append('title', title);
        formData.append('message', message);
        formData.append('start', start);
        formData.append('end', end);

        const announcementId = Number(idInput.value || 0);
        if (announcementId > 0) {
            formData.append('id', announcementId);
        }

        fetch('save_announcement.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Save failed: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Save announcement error:', error);
            alert('Could not save announcement.');
        });
    });
});
</script>
