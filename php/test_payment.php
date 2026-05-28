<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Debug Test</title>
    <style>
        body { font-family: monospace; background: #f0f0f0; padding: 20px; }
        .box { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #1a4a72; }
        .test-btn { background: #1a4a72; color: white; padding: 8px 12px; border: none; cursor: pointer; margin: 5px 0; }
        .test-btn:hover { background: #2a6aaa; }
        .success { background: #e8f5e9; }
        .error { background: #ffebee; }
        .warning { background: #fff3e0; }
        code { background: #f5f5f5; padding: 2px 6px; }
    </style>
</head>
<body>
    <h1>Payment Submission Debug</h1>

    <div class="box">
        <h3>Session Status</h3>
        <p><strong>Session Started:</strong> <?= isset($_SESSION) ? 'YES' : 'NO' ?></p>
        <p><strong>User Logged In:</strong> <?= isset($_SESSION['user']) ? 'YES' : 'NO' ?></p>
        <?php if (isset($_SESSION['user'])): ?>
            <p><strong>User ID:</strong> <?= intval($_SESSION['user']['id']) ?></p>
            <p><strong>User Role:</strong> <?= htmlspecialchars($_SESSION['user']['role'] ?? 'UNKNOWN') ?></p>
            <p><strong>Role Check (must be 'user'):</strong> <?= (strtolower(trim($_SESSION['user']['role'] ?? '')) === 'user') ? 'PASS' : 'FAIL' ?></p>
        <?php else: ?>
            <p style="color: red;"><strong>ERROR: Not logged in. Log in before testing.</strong></p>
        <?php endif; ?>
    </div>

    <div class="box">
        <h3>Test Payment Submission</h3>
        <p>Fill in test data and click "Submit Test Payment":</p>
        <form id="testForm">
            <div>
                <label>Appointment ID:</label><br>
                <input type="number" id="testAppointmentId" value="1" style="width: 100%; padding: 5px;">
            </div>
            <div style="margin-top: 10px;">
                <label>Amount:</label><br>
                <input type="number" id="testAmount" value="500" step="0.01" style="width: 100%; padding: 5px;">
            </div>
            <div style="margin-top: 10px;">
                <label>Method:</label><br>
                <input type="text" id="testMethod" value="Bank - BPI" style="width: 100%; padding: 5px;">
            </div>
            <div style="margin-top: 10px;">
                <label>Reference Number:</label><br>
                <input type="text" id="testReference" value="test123" style="width: 100%; padding: 5px;">
            </div>
            <button type="button" class="test-btn" onclick="testPaymentSubmit()">Submit Test Payment</button>
        </form>
    </div>

    <div class="box" id="resultBox" style="display: none;">
        <h3>Response</h3>
        <div id="resultContent"></div>
    </div>

    <script>
        async function testPaymentSubmit() {
            const appointmentId = document.getElementById('testAppointmentId').value;
            const amount = document.getElementById('testAmount').value;
            const method = document.getElementById('testMethod').value;
            const reference = document.getElementById('testReference').value;

            console.log('Sending:', { appointment_id: appointmentId, amount, method, reference_number: reference });

            try {
                const response = await fetch('record_transaction.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    credentials: 'same-origin',
                    body: new URLSearchParams({
                        appointment_id: appointmentId,
                        amount: amount,
                        method: method,
                        reference_number: reference
                    })
                });

                const text = await response.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    data = { raw_text: text };
                }

                const resultBox = document.getElementById('resultBox');
                const resultContent = document.getElementById('resultContent');
                resultBox.style.display = 'block';
                
                let html = `<p><strong>Status:</strong> ${response.status}</p>`;
                html += `<p><strong>OK:</strong> ${response.ok}</p>`;
                html += `<p><strong>Response:</strong></p>`;
                html += `<pre style="background: #f5f5f5; padding: 10px; overflow: auto; max-height: 200px;">${JSON.stringify(data, null, 2)}</pre>`;
                
                if (data.success) {
                    resultBox.className = 'box success';
                    html = '<h4 style="color: green;">✓ SUCCESS</h4>' + html;
                } else {
                    resultBox.className = 'box error';
                    html = '<h4 style="color: red;">✗ FAILED</h4>' + html;
                    if (data.message) {
                        html = `<p style="color: red; font-weight: bold;">${data.message}</p>` + html;
                    }
                }

                resultContent.innerHTML = html;
                console.log('Response:', data);
            } catch (err) {
                document.getElementById('resultBox').style.display = 'block';
                document.getElementById('resultBox').className = 'box error';
                document.getElementById('resultContent').innerHTML = `<h4>Network Error</h4><p>${err.message}</p>`;
                console.error('Error:', err);
            }
        }
    </script>
</body>
</html>
