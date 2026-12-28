<?php
require_once __DIR__ . '/config/config.php';

$seo_title = 'About Us — ' . ($site_name ?? 'Rabbani Zone');
$seo_description = 'Discover the AURA Luxury heritage — 30+ years of Swiss watchmaking excellence, certified diamond jewelry, and bespoke leather craftsmanship. Book a private viewing.';
$seo_breadcrumbs = [['name' => 'About', 'url' => 'about.php']];
require_once __DIR__ . '/includes/header.php'; ?>

<!-- ── PAGE HERO ── -->
<section class="page-hero">
    <div class="page-hero-bg" style="background-image:url('assets/images/brand_story.jpg');"></div>
    <div class="page-hero-overlay"></div>
    <div class="container page-hero-content">
        <span class="eyebrow-tag reveal"><i class="fa-solid fa-gem"></i> Est. 1994</span>
        <h1 class="reveal reveal-delay-1">Our <em>Heritage</em></h1>
        <p class="reveal reveal-delay-2">Thirty years of Swiss engineering precision, conflict-free diamonds, and bespoke luxury craftsmanship — all woven into every piece we curate.</p>
        <nav class="breadcrumb reveal reveal-delay-3">
            <a href="index.php">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span class="current">About Us</span>
        </nav>
    </div>
</section>

<!-- ── BRAND STORY SPLIT ── -->
<section class="about-story-section section-gap">
    <div class="container">
        <div class="about-story-grid">
            <div class="about-story-visual reveal-left">
                <img src="assets/images/brand_story.jpg" alt="AURA Atelier" loading="lazy" onerror="this.src='assets/images/product_fallback.jpg'">
                <div class="about-visual-badge glass-gold">
                    <span class="about-visual-year font-accent">1994</span>
                    <span class="about-visual-label">Year Founded</span>
                </div>
            </div>
            <div class="about-story-text reveal-right">
                <span class="eyebrow-tag"><i class="fa-solid fa-star"></i> Our Story</span>
                <h2>Where <em>Artistry</em><br>Meets Precision</h2>
                <div class="gold-divider"></div>
                <p>Rabbani Zone was born in 1994 from a singular obsession — to make the world's finest timepieces, diamonds, and leather goods accessible to those who truly understand quality. What began as a small Geneva atelier has grown into one of Pakistan's most trusted luxury destinations.</p>
                <p>Every piece we curate passes through a rigorous 47-point quality inspection. Our master horologists and gemologists travel to Switzerland, Antwerp, and Florence to source only the finest materials. We don't sell products — we deliver heirlooms.</p>
                <div class="about-pillars-grid">
                    <div class="about-pillar-item">
                        <i class="fa-solid fa-gem"></i>
                        <div>
                            <h4>Certified Authentic</h4>
                            <p>Every piece comes with a Certificate of Authenticity and holographic security tag.</p>
                        </div>
                    </div>
                    <div class="about-pillar-item">
                        <i class="fa-solid fa-shield-halved"></i>
                        <div>
                            <h4>5-Year Warranty</h4>
                            <p>All Swiss timepieces carry an extended 5-year service warranty, backed by our atelier.</p>
                        </div>
                    </div>
                    <div class="about-pillar-item">
                        <i class="fa-solid fa-truck-fast"></i>
                        <div>
                            <h4>Insured Delivery</h4>
                            <p>Every shipment is fully insured and arrives in our signature AURA presentation box.</p>
                        </div>
                    </div>
                    <div class="about-pillar-item">
                        <i class="fa-solid fa-headset"></i>
                        <div>
                            <h4>Private Concierge</h4>
                            <p>Dedicated account managers available 24/7 for our VIP clientele.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── STATS ROW ── -->
<section class="about-stats-section">
    <div class="container">
        <div class="about-stats-row">
            <div class="about-stat-item reveal">
                <span class="about-stat-num font-accent stat-number" data-target="30" data-suffix="+">30+</span>
                <span class="about-stat-label">Years of Excellence</span>
            </div>
            <div class="about-stat-divider"></div>
            <div class="about-stat-item reveal reveal-delay-1">
                <span class="about-stat-num font-accent stat-number" data-target="50000" data-suffix="+">50,000+</span>
                <span class="about-stat-label">Happy Clients</span>
            </div>
            <div class="about-stat-divider"></div>
            <div class="about-stat-item reveal reveal-delay-2">
                <span class="about-stat-num font-accent stat-number" data-target="1200" data-suffix="+">1,200+</span>
                <span class="about-stat-label">Luxury Pieces Curated</span>
            </div>
            <div class="about-stat-divider"></div>
            <div class="about-stat-item reveal reveal-delay-3">
                <span class="about-stat-num font-accent stat-number" data-target="47">47</span>
                <span class="about-stat-label">Point Quality Check</span>
            </div>
        </div>
    </div>
</section>

<!-- ── VALUES GRID ── -->
<section class="about-values-section section-gap">
    <div class="container">
        <div class="section-title reveal">
            <div class="eyebrow"><i class="fa-solid fa-star"></i> Our Values</div>
            <h2>The <em>AURA</em> Promise</h2>
            <p>Six founding principles that guide every decision we make — from sourcing to delivery.</p>
        </div>
        <div class="values-grid">
            <?php
            $values = [
                ['fa-gem','Authenticity','Every product is certified genuine. We partner directly with Swiss manufactures and Antwerp diamond houses — no middlemen.'],
                ['fa-magnifying-glass','Precision','Our 47-point quality inspection rejects anything short of perfection. Only 1 in 5 pieces pass our standards.'],
                ['fa-hand-holding-heart','Craftsmanship','We celebrate the artisans behind each piece — their decades of training are what make our pieces timeless.'],
                ['fa-shield-halved','Integrity','Transparent pricing, honest descriptions, and zero compromise on quality. Our reputation is non-negotiable.'],
                ['fa-earth-asia','Sustainability','Conflict-free sourcing, FSC-certified packaging, and carbon-neutral delivery across Pakistan.'],
                ['fa-star','Legacy','We curate heirlooms, not just products. Each purchase is the beginning of a multigenerational story.'],
            ];
            foreach ($values as $i => $v): ?>
            <div class="value-card reveal reveal-delay-<?php echo ($i % 4) + 1; ?>">
                <div class="value-card-icon"><i class="fa-solid fa-<?php echo $v[0]; ?>"></i></div>
                <h3><?php echo $v[1]; ?></h3>
                <p><?php echo $v[2]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── TEAM ── -->
<section class="about-team-section section-gap" style="background:var(--dark-bg2); border-top:1px solid var(--border-color);">
    <div class="container">
        <div class="section-title reveal">
            <div class="eyebrow"><i class="fa-solid fa-users"></i> The Atelier</div>
            <h2>Meet Our <em>Experts</em></h2>
            <p>Our team of certified horologists, gemologists, and luxury consultants are here for you.</p>
        </div>
        <div class="team-grid">
            <?php
            $team = [
                ['Hassan Ali','Master Horologist, 20 yrs','fa-award','#d4af37'],
                ['Sarah Khan','Certified Gemologist (GIA)','fa-gem','#4cc9f0'],
                ['Omar Sheikh','VIP Client Relations','fa-star','#2eb872'],
                ['Zara Malik','Creative Director','fa-palette','#c026d3'],
            ];
            foreach ($team as $i => $m): ?>
            <div class="team-card reveal reveal-delay-<?php echo $i + 1; ?>">
                <div class="team-avatar" style="background:var(--grad-gold);">
                    <i class="fa-solid fa-<?php echo $m[2]; ?>" style="font-size:2rem; color:#000;"></i>
                </div>
                <h3><?php echo $m[0]; ?></h3>
                <span class="team-role"><?php echo $m[1]; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── CTA ── -->
<section class="about-cta-section">
    <div class="container">
        <div class="about-cta-card glass-gold reveal">
            <div class="about-cta-icon"><i class="fa-solid fa-gem"></i></div>
            <h2>Experience <em>AURA</em> In Person</h2>
            <p>Book a private showroom appointment and let our concierge team curate a personalised selection just for you.</p>
            <div class="about-cta-btns">
                <a href="contact.php" class="btn btn-solid btn-lg"><i class="fa-solid fa-calendar"></i> Book Appointment</a>
                <a href="shop.php" class="btn btn-lg"><i class="fa-solid fa-gem"></i> Explore Collections</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>