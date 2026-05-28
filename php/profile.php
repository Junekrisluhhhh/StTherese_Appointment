<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$userData = $_SESSION['user'] ?? [];
$userId = $_SESSION['user_id'] ?? ($userData['id'] ?? null);

if (!empty($userId)) {
    if (!isset($conn)) {
        include_once __DIR__ . '/db.php';
    }

    if (isset($conn)) {
        $hasUsers = $conn->query("SHOW TABLES LIKE 'users'");
        if ($hasUsers && $hasUsers->num_rows === 1) {
            $birthColumn = '';
            $colBirthdate = $conn->query("SHOW COLUMNS FROM users LIKE 'birthdate'");
            $colBirthday = $conn->query("SHOW COLUMNS FROM users LIKE 'birthday'");
            if ($colBirthdate && $colBirthdate->num_rows > 0) {
                $birthColumn = 'birthdate';
            } elseif ($colBirthday && $colBirthday->num_rows > 0) {
                $birthColumn = 'birthday';
            }

            $select = 'SELECT fullname, email, role';
            if ($birthColumn !== '') {
                $select .= ", {$birthColumn} AS birthdate";
            }
            $select .= ' FROM users WHERE id = ? LIMIT 1';

            $stmt = $conn->prepare($select);
            if ($stmt) {
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $res->num_rows === 1) {
                    $row = $res->fetch_assoc();

                    // Keep session user in sync with DB.
                    $userData['fullname'] = $row['fullname'] ?? $userData['fullname'] ?? '';
                    $userData['email'] = $row['email'] ?? $userData['email'] ?? '';
                    $userData['role'] = $row['role'] ?? $userData['role'] ?? '';
                    $userData['birthdate'] = $row['birthdate'] ?? $userData['birthdate'] ?? $userData['birthday'] ?? '';

                    $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], $userData);
                }
                $stmt->close();
            }
        }
    }
}

$birthdateValue = $userData['birthdate'] ?? $userData['birthday'] ?? '';
$ageText = '';
if (!empty($birthdateValue)) {
    try {
        $birthDate = new DateTime($birthdateValue);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
        $ageText = $age . ' YEARS OLD';
    } catch (Exception $e) {
        $ageText = '';
    }
}
?>

<div id="profile-overlay" class="overlay-container">
    <div class="form-content">
        <span class="modal-close-btn" onclick="hideOverlays()">&times;</span>
        
        <div class="modal-header-section">
            <i class="fa-solid fa-circle-user main-profile-icon"></i>
            <h2 class="modal-title">PROFILE</h2>
            <div class="title-separator"></div>
        </div>

        <div class="modal-info-container">
            <h3 class="user-category"><?php echo isset($_SESSION['user']['role']) ? strtoupper($_SESSION['user']['role']) : 'USER'; ?></h3>
            
            <div class="info-grid">
                <div class="info-row">
                    <span class="info-label">NAME</span>
                    <span class="info-value" id="profileName"><?php echo htmlspecialchars($_SESSION['user']['fullname'] ?? $_SESSION['user']['name'] ?? ''); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">EMAIL</span>
                    <span class="info-value" id="profileEmail"><?php echo htmlspecialchars($_SESSION['user']['email'] ?? ''); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">BIRTHDATE</span>
                    <span class="info-value" id="profileBirthdate"><?php echo htmlspecialchars($birthdateValue); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">AGE</span>
                    <span class="info-value" id="profileAge"><?php echo htmlspecialchars($ageText); ?></span>
                </div>
                <div class="info-row info-row-password">
                    <span class="info-label">PASSWORD</span>
                    <div class="password-inline-wrap">
                        <span class="info-value">******</span>
                        <button id="showChangePassword" class="action-btn small-action-btn" type="button">Change</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer-buttons">
            <button id="editInfoBtn" class="action-btn" type="button">EDIT INFO</button>
            <button id="saveInfoBtn" class="action-btn" type="button" style="display:none; background:#28a745;">SAVE INFO</button>
            <button class="action-btn logout-btn" type="button" onclick="logout()">LOG OUT</button>
        </div>

        <div id="profileEditForm" style="display:none; margin-top:20px; text-align:left;">
            <div class="user-form-field">
                <label for="editName">Full Name</label>
                <input type="text" id="editName" name="fullname" autocomplete="name" value="<?php echo htmlspecialchars($_SESSION['user']['name'] ?? $_SESSION['user']['fullname'] ?? ''); ?>" required>
            </div>
            <div class="user-form-field">
                <label for="editEmail">Email</label>
                <input type="email" id="editEmail" name="email" autocomplete="email" value="<?php echo htmlspecialchars($_SESSION['user']['email'] ?? ''); ?>" required>
            </div>
            <div class="user-form-field">
                <label for="editBirthdate">Birthdate</label>
                <input type="date" id="editBirthdate" name="birthdate" value="<?php echo htmlspecialchars($birthdateValue); ?>" required>
            </div>
            <button id="cancelEditBtn" class="action-btn" type="button" style="background:#d9534f; width:100%; margin-top:10px;">CANCEL</button>
        </div>

        <div class="password-change-wrapper" style="margin-top:20px; display:none; text-align:left;" id="passwordChangeContainer">
            <form id="passwordChangeForm" action="update_password.php" method="POST">
                <input type="hidden" name="user_id" value="<?php echo isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0; ?>">
                <!-- Invisible username field for browser autofill and accessibility -->
                <input type="text" name="username" id="passwordUsername" value="<?php echo htmlspecialchars($_SESSION['user']['email'] ?? ''); ?>" autocomplete="username" style="position:absolute; left:-9999px; top:-9999px; opacity:0; height:1px; width:1px; border:0; padding:0; margin:0;">
                <div class="user-form-field">
                    <label for="current_password">Current Password</label>
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                </div>
                <div class="user-form-field">
                    <label for="new_password">New Password</label>
                    <input id="new_password" type="password" name="new_password" autocomplete="new-password" required>
                </div>
                <div class="user-form-field">
                    <label for="confirm_password">Confirm New Password</label>
                    <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" required>
                </div>
                <button type="submit" class="action-btn" style="background:#28a745; width:100%;">Save Password</button>
            </form>
        </div>
    </div>
</div>

<style>
    .overlay-container {
        display: none; /* Hidden by default */
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5); /* Semi-transparent background */
        backdrop-filter: blur(5px);
        z-index: 9999;
        justify-content: center;
        align-items: center;
        font-family: 'Montserrat', sans-serif;
    }

    .form-content {
        background-color: #ddd6c8fa; /* Beige color from your screenshot */
        width: 550px;
        padding: 40px;
        border-radius: 30px;
        position: relative;
        text-align: center;
    }

    .modal-close-btn {
        position: absolute;
        top: 20px;
        right: 25px;
        background: none;
        border: none;
        font-size: 35px;
        cursor: pointer;
    }

    .main-profile-icon { font-size: 80px; color: #000; }
    .modal-title { font-size: 32px; letter-spacing: 5px; margin: 10px 0; }
    .title-separator { width: 60%; height: 2px; background: #000; margin: 0 auto 20px; }

    .modal-info-container {
        background: #b3a4849f;
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 30px;
    }

    .user-category {
        font-size: 16px;
        letter-spacing: 2px;
        font-weight: 700;
        color: #000;
        margin: -10px 0 20px 0;
    }

    .info-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
        font-weight: 700;
    }

    .info-label {
        text-align: left;
        flex: 0 0 30%;
        max-width: 30%;
    }

    .info-value {
        text-align: left;
        flex: 0 0 70%;
        max-width: 70%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .info-row-password {
        align-items: center;
    }

    .password-inline-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 70%;
    }

    .password-inline-wrap .info-value {
        flex: 1;
        margin-right: 6px;
    }

    .modal-footer-buttons { display: flex; gap: 20px; }
    .action-btn {
        transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
        background-color: #998c6d; /* Button color from screenshot */
        border: none;
        padding: 15px;
        border-radius: 50px;
        font-weight: 700;
        flex: 1;
        cursor: pointer;
    }

    .action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.4);
}

    .small-action-btn {
        font-size: 12px;
        padding: 7px 12px;
        border-radius: 12px;
        background-color: #1a4a72;
        color: #fff;
        font-weight: 800;
        text-transform: uppercase;
    }
    .small-action-btn:hover {
        background-color: #163a58;
    }

.action-btn.logout-btn:hover {
    background-color: #b32d2d; /* A professional deep red */
    color: white;              /* Optional: changes text to white for better contrast */
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(179, 45, 45, 0.4); /* Red-tinted shadow */
}

</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const showBtn = document.getElementById('showChangePassword');
    const container = document.getElementById('passwordChangeContainer');
    const form = document.getElementById('passwordChangeForm');
    const resultBox = document.createElement('div');
    resultBox.style.marginTop = '10px';

    if (!showBtn || !form || !container) return;

    showBtn.addEventListener('click', function(e) {
        e.preventDefault();
        const isVisible = container.style.display === 'block';
        container.style.display = isVisible ? 'none' : 'block';
        showBtn.textContent = isVisible ? 'Change' : 'Cancel';

        if (isVisible) {
            form.reset();
            resultBox.textContent = '';
        }
    });

    container.appendChild(resultBox);

    const editInfoBtn = document.getElementById('editInfoBtn');
    const saveInfoBtn = document.getElementById('saveInfoBtn');
    const cancelEditBtn = document.getElementById('cancelEditBtn');
    const profileEditForm = document.getElementById('profileEditForm');
    const profileDetails = document.querySelector('.info-grid');

    if (editInfoBtn && saveInfoBtn && cancelEditBtn && profileEditForm && profileDetails) {
        editInfoBtn.addEventListener('click', function() {
            profileEditForm.style.display = 'block';
            profileDetails.style.display = 'none';
            editInfoBtn.style.display = 'none';
            saveInfoBtn.style.display = 'inline-flex';
        });

        cancelEditBtn.addEventListener('click', function() {
            profileEditForm.style.display = 'none';
            profileDetails.style.display = 'block';
            editInfoBtn.style.display = 'inline-flex';
            saveInfoBtn.style.display = 'none';
        });

        saveInfoBtn.addEventListener('click', function() {
            const newName = document.getElementById('editName').value.trim();
            const newEmail = document.getElementById('editEmail').value.trim();
            const newBirthdate = document.getElementById('editBirthdate').value;

            if (!newName || !newEmail || !newBirthdate) {
                alert('Please fill in all fields.');
                return;
            }

            const birthdate = new Date(newBirthdate);
            const age = new Date().getFullYear() - birthdate.getFullYear();

            const body = new FormData();
            body.append('user_id', '<?php echo isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : 0; ?>');
            body.append('name', newName);
            body.append('email', newEmail);
            body.append('birthdate', newBirthdate);

            fetch('update_profile.php', {
                method: 'POST',
                body
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('profileName').textContent = newName;
                    document.getElementById('profileEmail').textContent = newEmail;
                    document.getElementById('profileBirthdate').textContent = newBirthdate;
                    document.getElementById('profileAge').textContent = age + ' YEARS OLD';

                    profileEditForm.style.display = 'none';
                    profileDetails.style.display = 'block';
                    editInfoBtn.style.display = 'inline-flex';
                    saveInfoBtn.style.display = 'none';

                    alert('Profile updated successfully.');
                } else {
                    alert(data.message || 'Could not update profile.');
                }
            })
            .catch(err => {
                console.error('Update profile failed', err);
                alert('Error saving profile.');
            });
        });
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(form);

        fetch('update_password.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            resultBox.textContent = data.message || 'Password update response received.';
            resultBox.style.color = data.success ? '#0a7b12' : '#be1e2d';

            if (data.success) {
                form.reset();
                setTimeout(() => {
                    form.style.display = 'none';
                    showBtn.textContent = 'CHANGE PASSWORD';
                }, 1500);
            }
        })
        .catch(err => {
            console.error('Password update error:', err);
            resultBox.textContent = 'An error occurred while updating password.';
            resultBox.style.color = '#be1e2d';
        });
    });
});

function logout() {
    window.location.href = 'logout.php';
}
</script>
