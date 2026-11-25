<!--<!DOCTYPE html>-->
<!--<html>-->
<!--<head>-->
<!--<meta charset="UTF-8">-->
<!--<title>Redirecting…</title>-->

<!--<script>-->
<!--window.onload = function () {-->

    <!--// 🔥 Android Intent URL (AUTO OPEN)-->
<!--    const intentUrl =-->
<!--        "intent://payment-success" +-->
<!--        "#Intent;" +-->
<!--        "scheme=com.liloTv.app;" +-->
<!--        "package=com.liloTv.app;" +-->
<!--        "end";-->

<!--    window.location.href = intentUrl;-->
<!--};-->

<!--// fallback button-->
<!--function openApp() {-->
<!--    const intentUrl =-->
<!--        "intent://payment-success" +-->
<!--        "#Intent;" +-->
<!--        "scheme=com.liloTv.app;" +-->
<!--        "package=com.liloTv.app;" +-->
<!--        "end";-->
<!--    window.location.href = intentUrl;-->
<!--}-->
<!--</script>-->
<!--</head>-->

<!--<body style="text-align:center;margin-top:80px;">-->
<!--    <p>Payment Successful</p>-->
<!--    <button onclick="openApp()">Open App</button>-->
<!--</body>-->
<!--</html>-->

<!--// Auto attempt after 1 second-->
<!--        // setTimeout(function () {-->
<!--        //     openApp();-->
<!--        // }, 5000);-->

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payment Successful</title>

<!-- AUTO DEEP LINK (DO NOT TOUCH) -->
<script>
window.onload = function () {
    window.location.href = "lilotv://payment-success";
};
</script>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: radial-gradient(circle at top, #1c2b38, #060b10);
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
    padding: 20px;
}

.card {
    background: #ffffff;
    width: 100%;
    max-width: 380px;
    border-radius: 24px;
    padding: 42px 28px;
    text-align: center;
    box-shadow: 0 25px 60px rgba(0,0,0,0.35);
    animation: rise .7s ease;
}

@keyframes rise {
    from { transform: translateY(70px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.icon {
    width: 88px;
    height: 88px;
    margin: 0 auto 20px;
    border-radius: 50%;
    background: linear-gradient(135deg,#d1ffe8,#a6ffd5);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 44px;
    color: #12b76a;
    animation: pulse 1.2s infinite alternate;
}

@keyframes pulse {
    from { transform: scale(1); }
    to { transform: scale(1.08); }
}

h2 {
    font-size: clamp(22px, 5vw, 26px);
    color: #12b76a;
    margin: 12px 0;
}

p {
    font-size: clamp(14px, 4vw, 16px);
    color: #555;
    line-height: 1.5;
    margin-bottom: 32px;
}

.btn {
    width: 100%;
    padding: 16px;
    border-radius: 14px;
    border: none;
    font-size: 16px;
    font-weight: 600;
    background: linear-gradient(135deg,#000,#2f2f2f);
    color: white;
    cursor: pointer;
    transition: transform .15s ease, box-shadow .15s ease;
    box-shadow: 0 10px 24px rgba(0,0,0,.3);
}

.btn:active {
    transform: scale(.97);
}

.info {
    margin-top: 16px;
    font-size: 13px;
    color: #999;
    animation: blink 1.4s infinite;
}

@keyframes blink {
    0% {opacity:.4;}
    50% {opacity:1;}
    100% {opacity:.4;}
}

/* Tablet & desktop polish */
@media (min-width: 600px) {
    .card {
        padding: 48px 34px;
    }
}
</style>

<!-- BUTTON FALLBACK (DO NOT TOUCH) -->
<script>
function openApp() {
    window.location.href = "https://neopurush.com/payment-success";
}
</script>

</head>

<body>

<div class="card">

    <div class="icon">✓</div>

    <h2>Payment Successful</h2>

    <p>
        Your subscription has been activated successfully.  
        You can now continue enjoying all features without interruption.
    </p>

    <button class="btn" onclick="openApp()">Go to Home</button>

    <div class="info">Opening the app automatically…</div>

</div>

</body>
</html>
