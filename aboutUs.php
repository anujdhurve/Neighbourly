<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/aboutUs.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<!-- ══ HERO ═════════════════════════════════════════ -->
<section class="about-hero">
    <div class="hero-blob blob-1"></div>
    <div class="hero-blob blob-2"></div>
    <div class="about-hero-inner">
        <div class="hero-emoji-stack">
            <span class="float-emoji e1">📦</span>
            <span class="float-emoji e2">🤝</span>
            <span class="float-emoji e3">🌱</span>
            <span class="float-emoji e4">💚</span>
        </div>
        <h1 class="about-hero-title">
            We're Neighbourly —<br>
            <span class="title-highlight">and we're glad you're here.</span>
        </h1>
        <p class="about-hero-sub">
            A platform built by college students who believe that one person's
            unused item is another person's treasure. No money. No shipping.
            Just neighbours helping neighbours.
        </p>
        <a href="./explore.php" class="hero-cta-btn">
            <i class="fa-solid fa-compass"></i> Start Exploring
        </a>
    </div>
</section>

<!-- ══ OUR STORY ════════════════════════════════════ -->
<section class="story-section">
    <div class="section-container">
        <div class="story-grid">
            <div class="story-text">
                <span class="eyebrow">✨ Our Story</span>
                <h2>It started with a bookshelf.</h2>
                <p>
                    Picture this — a college dorm room, three students, and a perfectly
                    good bookshelf that someone was about to throw away simply because
                    they were moving. That felt wrong. Really wrong.
                </p>
                <p>
                    So we built Neighbourly — a place where unused things find new homes,
                    where strangers become neighbours, and where a simple act of sharing
                    can make someone's entire week.
                </p>
                <p>
                    We're not a marketplace. We're not a charity. We're just a community
                    of people who think the world's a little better when we look out for
                    each other.
                </p>
            </div>
            <div class="story-visual">
                <div class="story-card story-card-1">
                    <i class="fa-solid fa-lightbulb"></i>
                    <p>"What if we built something for this?"</p>
                    <span>— The spark, circa 2024</span>
                </div>
                <div class="story-card story-card-2">
                    <i class="fa-solid fa-code"></i>
                    <p>Countless cups of coffee and late nights later...</p>
                    <span>— The build</span>
                </div>
                <div class="story-card story-card-3">
                    <i class="fa-solid fa-heart"></i>
                    <p>Neighbourly was born. 🎉</p>
                    <span>— The launch</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══ VALUES ════════════════════════════════════════ -->
<section class="values-section">
    <div class="section-container">
        <span class="eyebrow">💡 What We Believe</span>
        <h2 class="section-title">Our values aren't just words on a wall.</h2>
        <p class="section-sub">They're the reason we built this thing in the first place.</p>

        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon" style="background:#D8F3DC;">🌱</div>
                <h3>Sustainability</h3>
                <p>Every item shared is one less thing in a landfill. Small acts, big impact. We're serious about this one.</p>
            </div>
            <div class="value-card">
                <div class="value-icon" style="background:#fef3e8;">🤝</div>
                <h3>Community</h3>
                <p>Neighbours aren't just the people next door. They're the people who show up. We're building that culture.</p>
            </div>
            <div class="value-card">
                <div class="value-icon" style="background:#D8F3DC;">💸</div>
                <h3>Free. Always.</h3>
                <p>No price tags. No hidden fees. Neighbourly will always be free because generosity shouldn't cost anything.</p>
            </div>
            <div class="value-card">
                <div class="value-icon" style="background:#fef3e8;">🔒</div>
                <h3>Trust & Safety</h3>
                <p>You only connect with someone after your request is accepted. No spam. No strangers out of nowhere.</p>
            </div>
        </div>
    </div>
</section>

<!-- ══ HOW IT WORKS ══════════════════════════════════ -->
<section class="how-section">
    <div class="section-container">
        <span class="eyebrow">🚀 How It Works</span>
        <h2 class="section-title">Embarrassingly simple.</h2>
        <p class="section-sub">We designed it so your grandparent could use it. (Hi, grandparent! 👋)</p>

        <div class="steps-row">
            <div class="step-item">
                <div class="step-bubble">1</div>
                <div class="step-connector"></div>
                <i class="fa-solid fa-camera step-icon"></i>
                <h3>List it</h3>
                <p>Got something you don't need? Take a photo, write a short description, and post it. Done. 2 minutes, tops.</p>
            </div>
            <div class="step-arrow"><i class="fa-solid fa-arrow-right"></i></div>
            <div class="step-item">
                <div class="step-bubble">2</div>
                <i class="fa-solid fa-bell step-icon"></i>
                <h3>Get a request</h3>
                <p>A neighbour spots your item and sends you a message request. You review and decide — no pressure, ever.</p>
            </div>
            <div class="step-arrow"><i class="fa-solid fa-arrow-right"></i></div>
            <div class="step-item">
                <div class="step-bubble">3</div>
                <i class="fa-solid fa-handshake step-icon"></i>
                <h3>Make someone's day</h3>
                <p>Chat, coordinate, hand it over. Watch that item go from "clutter" to "someone's new favourite thing."</p>
            </div>
        </div>
    </div>
</section>

<!-- ══ TEAM ══════════════════════════════════════════ -->
<section class="team-section">
    <div class="section-container">
        <span class="eyebrow">👋 Meet the Team</span>
        <h2 class="section-title">Three students. One big idea.</h2>
        <p class="section-sub">
            We're a group of college students who turned a semester project into
            something we're genuinely proud of.
        </p>

        <div class="team-grid">

            <!-- Member 1 — replace details as needed -->
            <div class="team-card">
                <div class="team-avatar" style="background: linear-gradient(135deg,#52B788,#2D6A4F);">
                    <span>A</span>
                </div>
                <h3 class="team-name">Anuj Dhurve</h3>
                <p class="team-role">Full Stack Developer</p>
                <p class="team-bio">
                    The one who said "I can build this" at 11pm before a deadline
                    and actually did. Loves clean code almost as much as strong coffee.
                </p>
                <div class="team-socials">
                    <a href="#" title="GitHub"><i class="fa-brands fa-github"></i></a>
                    <a href="#" title="LinkedIn"><i class="fa-brands fa-linkedin"></i></a>
                    <a href="#" title="Email"><i class="fa-solid fa-envelope"></i></a>
                </div>
            </div>

            <!-- Member 2 -->
            <div class="team-card team-card-featured">
                <div class="team-avatar" style="background: linear-gradient(135deg,#F4A261,#e8894a);">
                    <span>B</span>
                </div>
                <h3 class="team-name">Ashna Roseline Bara</h3>
                <p class="team-role">UI/UX & Frontend</p>
                <p class="team-bio">
                    Made sure Neighbourly didn't look like a 2005 website. Has
                    strong opinions about button roundness. We respect that.
                </p>
                <div class="team-socials">
                    <a href="#" title="GitHub"><i class="fa-brands fa-github"></i></a>
                    <a href="#" title="LinkedIn"><i class="fa-brands fa-linkedin"></i></a>
                    <a href="#" title="Email"><i class="fa-solid fa-envelope"></i></a>
                </div>
            </div>

            <!-- Member 3 -->
            <div class="team-card">
                <div class="team-avatar" style="background: linear-gradient(135deg,#74C69D,#40916C);">
                    <span>C</span>
                </div>
                <h3 class="team-name">Yasharth shukla</h3>
                <p class="team-role">Backend & Database</p>
                <p class="team-bio">
                    The one who made sure nothing broke (usually). Knows SQL
                    better than most people know their own names. Low-key legend.
                </p>
                <div class="team-socials">
                    <a href="#" title="GitHub"><i class="fa-brands fa-github"></i></a>
                    <a href="#" title="LinkedIn"><i class="fa-brands fa-linkedin"></i></a>
                    <a href="#" title="Email"><i class="fa-solid fa-envelope"></i></a>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ══ CONTACT ═══════════════════════════════════════ -->
<section class="contact-section">
    <div class="section-container">
        <div class="contact-grid">
            <div class="contact-text">
                <span class="eyebrow">📬 Get In Touch</span>
                <h2>We'd actually love to hear from you.</h2>
                <p>
                    Got feedback? A bug to report? Want to collaborate?
                    Or just want to say hi? Our inbox is always open —
                    and we reply to every single message. Seriously.
                </p>
                <div class="contact-methods">
                    <a href="mailto:hello@neighbourly.app" class="contact-method">
                        <div class="contact-method-icon">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div>
                            <strong>Email us</strong>
                            <span>hello@neighbourly.app</span>
                        </div>
                    </a>
                    <a href="#" class="contact-method">
                        <div class="contact-method-icon">
                            <i class="fa-brands fa-instagram"></i>
                        </div>
                        <div>
                            <strong>Instagram</strong>
                            <span>@neighbourly.app</span>
                        </div>
                    </a>
                    <a href="#" class="contact-method">
                        <div class="contact-method-icon">
                            <i class="fa-brands fa-github"></i>
                        </div>
                        <div>
                            <strong>GitHub</strong>
                            <span>github.com/neighbourly</span>
                        </div>
                    </a>
                    <a href="#" class="contact-method">
                        <div class="contact-method-icon">
                            <i class="fa-brands fa-twitter"></i>
                        </div>
                        <div>
                            <strong>Twitter / X</strong>
                            <span>@neighbourlyapp</span>
                        </div>
                    </a>
                </div>
            </div>

            <div class="contact-cta-card">
                <div class="cta-card-emoji">🏘️</div>
                <h3>Ready to be a good neighbour?</h3>
                <p>Join the community and start sharing today. It's free, it's fun, and it honestly feels great.</p>
                <a href="./login.php" class="cta-card-btn">
                    <i class="fa-solid fa-user-plus"></i> Join Neighbourly
                </a>
                <a href="./explore.php" class="cta-card-link">
                    or browse items first <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<?php require './includes/footer.php'; ?>

</body>
</html>
