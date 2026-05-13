<?php
// Include database connection
require_once 'connect.php';

// Fetch active coupon from database
$query = "SELECT * FROM coupons WHERE status = 'active' ORDER BY created_at DESC LIMIT 1";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

$coupon = mysqli_fetch_assoc($result);

if (!$coupon) {
    die("<div style='text-align:center; padding:50px; font-family: sans-serif;'><h2>No active coupons available at this time.</h2></div>");
}

$expiry_date = date('F j, Y', strtotime($coupon['expiration_date']));
?>

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        background: linear-gradient(135deg, #f3e7ff 0%, #fce7f3 50%, #dbeafe 100%);
        min-height: 100vh;
        padding: 2rem;
    }

    .container {
        max-width: 600px;
        margin: 0 auto;
    }

    .title {
        font-size: 2.5rem;
        font-weight: bold;
        text-align: center;
        margin-bottom: 3rem;
        color: #1f2937;
    }

    .card-wrapper {
        position: relative;
        margin-bottom: 2rem;
    }

    .card-glow {
        position: absolute;
        inset: -4px;
        background: #845848;
        border-radius: 1rem;
        filter: blur(8px);
        opacity: 0.25;
        transition: opacity 0.3s;
    }

    .card-wrapper:hover .card-glow {
        opacity: 0.4;
    }

    .coupon-card {
        position: relative;
        background: white;
        border-radius: 1rem;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(58, 51, 51, 0.04);
        overflow: hidden;
    }

    .details-section {
        padding: 15px 10px;
        text-align: center;
    }

    .save-badge {
        display: inline-block;
        background: #845848;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        margin-bottom: 1rem;
        font-size: 0.875rem;
        font-weight: 600;
    }

    .discount-text {
        font-size:20px;
        font-weight: bold;
        background: #845848;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 0.5rem;
    }

    .discount-description {
        color: #4b5563;
        font-size: 1.125rem;
        margin-bottom: 2rem;
    }

    .code-section {
        margin-top: 1rem;
    }

    .code-label {
        font-size: 0.875rem;
        color: #6b7280;
        font-weight: 500;
        margin-bottom: 0.75rem;
    }

    .code-container {
        display: flex;
        align-items: center;
        gap: 10px;
        background: linear-gradient(to right, #faf5ff, #fce7f3);
        border: 2px dashed #d8b4fe;
        border-radius: 0.75rem;
        padding: 0px;
    }

    .coupon-code {
        flex: 1;
        font-size: 1.5rem;
        font-weight: bold;
        color: #845848;
        letter-spacing: 0.05em;
        font-family: 'Courier New', monospace;
    }

    .copy-button {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: #845848;
        color: white;
        padding: 0.5rem 1rem;
        border: none;
        border-radius: 0.5rem;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.2s;
    }

    .copy-button:hover {
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        transform: scale(1.05);
    }

    .copy-button svg {
        width: 1.25rem;
        height: 1.25rem;
    }

    .expiry-text {
        font-size: 0.875rem;
        color: #6b7280;
        font-style: italic;
    }

    .corner-top {
        position: absolute;
        top: 0;
        right: 0;
        width: 5rem;
        height: 5rem;
        background: linear-gradient(135deg, rgba(192, 132, 252, 0.2), transparent);
        border-bottom-left-radius: 100%;
    }

    .corner-bottom {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 5rem;
        height: 5rem;
        background: linear-gradient(315deg, rgba(249, 168, 212, 0.2), transparent);
        border-top-right-radius: 100%;
    }

    .footer-text {
        margin-top: 2rem;
        text-align: center;
        color: #4b5563;
        font-size: 0.875rem;
    }

    .copied {
        animation: fadeIn 0.3s;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: scale(0.9); }
        to { opacity: 1; transform: scale(1); }
    }
</style>

<div class="container">
    
    <div class="card-wrapper">
        <div class="card-glow"></div>
        
        <div class="coupon-card">
            <div class="details-section">
                <div>
                    
                    <h2 class="discount-text"><?php echo htmlspecialchars($coupon['coupon_name']); ?></h2>
                </div>
                
                <div class="code-section">
                    <p class="code-label">USE COUPON CODE:</p>
                    
                    <div class="code-container">
                        <code class="coupon-code" id="couponCode"><?php echo htmlspecialchars($coupon['coupon_code']); ?></code>
                        
                        <button class="copy-button" id="copyButton" onclick="copyCouponCode()">
                            <svg id="copyIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                            </svg>
                            <svg id="checkIcon" style="display: none;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span id="buttonText">Copy</span>
                        </button>
                    </div>
                    
                    <p class="expiry-text">Expires: <?php echo $expiry_date; ?></p>
                </div>
            </div>
            
            <div class="corner-top"></div>
            <div class="corner-bottom"></div>
        </div>
    </div>
</div>

<script>
    function copyCouponCode() {
        const code = document.getElementById('couponCode').textContent;
        const button = document.getElementById('copyButton');
        const buttonText = document.getElementById('buttonText');
        const copyIcon = document.getElementById('copyIcon');
        const checkIcon = document.getElementById('checkIcon');
        
        navigator.clipboard.writeText(code).then(function() {
            // Show "Copied!" state
            copyIcon.style.display = 'none';
            checkIcon.style.display = 'block';
            buttonText.textContent = 'Copied!';
            button.classList.add('copied');
            
            // Reset after 2 seconds
            setTimeout(function() {
                copyIcon.style.display = 'block';
                checkIcon.style.display = 'none';
                buttonText.textContent = 'Copy';
            }, 2000);
        });
    }
</script>