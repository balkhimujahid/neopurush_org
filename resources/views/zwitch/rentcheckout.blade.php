<!DOCTYPE html>
<html>

<head>
    <title>Redirecting to payment...</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">

    <style>
        /* 2. Force the container to be 100% of the mobile screen */
        body,
        html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            /* Prevents awkward scrolling */
        }

        /* 3. Style the Zwitch Iframe or Container to fill the screen */
        #payment-container,
        iframe {
            width: 100% !important;
            height: 100% !important;
            border: none;
        }
    </style>
    <script src="https://payments.open.money/layer"></script>
</head>

<body>
    <p>Redirecting to secure payment...</p>
    <div id="payment-container">
    </div>
    <script>
        document.addEventListener("DOMContentLoaded", function() {

            Layer.checkout({
                    token: "{{ $token }}",
                    accesskey: "{{ $accessKey }}"
                },

                function(res) {
                    if (!res || !res.payment_id) {
                        alert("Payment not completed");
                        return;
                    }

                    window.location.href =
                        "/zwitch/rent/payment-success" +
                        "?payment_id=" + res.payment_id +
                        "&state={{ $state }}";
                },

                function(err) {
                    alert("Payment cancelled");
                }
            );

        });
    </script>
    <script>
        // Ensure the page scales correctly on load
        window.onload = function() {
            if (window.innerWidth < 600) {
                console.log("Mobile View Enabled");
                // You can call Zwitch specific mobile init functions here if they exist
            }
        };

        // If you are using an iframe, you can force its width via JS
        const iframe = document.querySelector('iframe');
        if (iframe) {
            iframe.style.width = '100vw';
            iframe.style.height = '100vh';
        }
    </script>
</body>

</html>
