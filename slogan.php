<style>
    .slogan-section {
        padding: 20px 0;
        text-align: center;
        background-color: #F5F6F2;
        margin: 0;
    }

    .slogan-text {
        font-size: clamp(18px, 4vw, 36px);
        font-weight: 700;
        font-family: 'Poppins', sans-serif;
        line-height: 1.2;
        display: inline-flex;
        gap: 8px;
    }

    /* Gradient for first part */
    .slogan-text span:first-child {
        background: linear-gradient(90deg, #845848, #b88b5e);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Typing text container */
    #typed-text {
        color: #333;
        
        /* cursor */
        white-space: nowrap;
    }
</style>

<section class="slogan-section">
    <div class="container">
        <h2 class="slogan-text">
            <span>We Sell Comfort</span>
            <span id="typed-text"></span>
        </h2>
    </div>
</section>

<!-- Typed.js script -->
<script src="https://cdn.jsdelivr.net/npm/typed.js@2.0.12"></script>
<script>
    new Typed("#typed-text", {
        strings: ["Not Just Chair"],
        typeSpeed: 80,      // typing speed
        backSpeed: 50,      // backspace speed
        startDelay: 300,    // delay before typing starts
        backDelay: 1500,    // pause before backspacing
        loop: true,         // keeps typing forever
        showCursor: true,
        cursorChar: '|'
    });
</script>