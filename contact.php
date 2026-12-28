<?php
require_once __DIR__ . '/config/config.php';

$seo_title = 'Contact Us — ' . ($site_name ?? 'Rabbani Zone');
$seo_description = 'Get in touch with AURA Luxury concierge. Inquire about bespoke collections, arrange private viewings, or speak with our expert team.';
$seo_breadcrumbs = [['name' => 'Contact', 'url' => 'contact.php']];
require_once __DIR__ . '/includes/header.php'; ?>

<!-- ── PAGE HERO ── -->
<section class="page-hero page-hero-sm">
    <div class="page-hero-bg" style="background:linear-gradient(135deg,#07070a 0%,#0c0c12 100%);"></div>
    <div class="page-hero-overlay"></div>
    <div class="container page-hero-content">
        <span class="eyebrow-tag reveal"><i class="fa-solid fa-envelope"></i> Get In Touch</span>
        <h1 class="reveal reveal-delay-1">Contact Our <em>Salon</em></h1>
        <p class="reveal reveal-delay-2">Inquire about bespoke collections, arrange private viewings, or speak with our concierge team.</p>
        <nav class="breadcrumb reveal reveal-delay-3">
            <a href="index.php">Home</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span class="current">Contact</span>
        </nav>
    </div>
</section>

<!-- ── CONTACT GRID ── -->
<section class="contact-section section-gap">
    <div class="container">
        <div class="contact-main-grid">

            <!-- Info Column -->
            <div class="contact-info-col">
                <div class="contact-info-card glass-card reveal">
                    <div class="contact-info-header">
                        <div class="contact-info-icon-wrap">
                            <i class="fa-solid fa-gem"></i>
                        </div>
                        <div>
                            <h3>The AURA Atelier</h3>
                            <p>Your personal luxury concierge</p>
                        </div>
                    </div>
                    <div class="contact-info-items">
                        <div class="contact-info-item">
                            <div class="contact-info-icon"><i class="fa-solid fa-location-dot"></i></div>
                            <div>
                                <span class="contact-info-label">Showroom</span>
                                <span class="contact-info-value"><?php echo htmlspecialchars($site_settings['site_address'] ?? 'Block 4, Gulshan-e-Iqbal, Karachi, Pakistan'); ?></span>
                            </div>
                        </div>
                        <div class="contact-info-item">
                            <div class="contact-info-icon"><i class="fa-solid fa-phone"></i></div>
                            <div>
                                <span class="contact-info-label">Telephone</span>
                                <a class="contact-info-value" href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $site_phone)); ?>"><?php echo htmlspecialchars($site_phone); ?></a>
                            </div>
                        </div>
                        <div class="contact-info-item">
                            <div class="contact-info-icon"><i class="fa-solid fa-envelope"></i></div>
                            <div>
                                <span class="contact-info-label">Email</span>
                                <a class="contact-info-value" href="mailto:<?php echo htmlspecialchars($site_email); ?>"><?php echo htmlspecialchars($site_email); ?></a>
                            </div>
                        </div>
                        <div class="contact-info-item">
                            <div class="contact-info-icon"><i class="fa-brands fa-whatsapp"></i></div>
                            <div>
                                <span class="contact-info-label">WhatsApp</span>
                                <a class="contact-info-value" href="https://wa.me/<?php echo htmlspecialchars(preg_replace('/\D+/', '', $site_phone)); ?>" target="_blank" rel="noopener noreferrer">Chat Instantly</a>
                            </div>
                        </div>
                        <div class="contact-info-item">
                            <div class="contact-info-icon"><i class="fa-solid fa-clock"></i></div>
                            <div>
                                <span class="contact-info-label">Salon Hours</span>
                                <span class="contact-info-value">Mon–Fri: 10AM–8PM<br>Sat: By Appointment<br>Sun: Closed</span>
                            </div>
                        </div>
                    </div>
                    <!-- Social / Direct Channels -->
                    <div class="contact-socials">
                        <a href="https://wa.me/<?php echo htmlspecialchars(preg_replace('/\D+/', '', $site_phone)); ?>" target="_blank" rel="noopener noreferrer" class="contact-social-btn" title="WhatsApp" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                        <a href="mailto:<?php echo htmlspecialchars($site_email); ?>" class="contact-social-btn" title="Email" aria-label="Email"><i class="fa-solid fa-envelope"></i></a>
                        <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $site_phone)); ?>" class="contact-social-btn" title="Telephone" aria-label="Call us"><i class="fa-solid fa-phone"></i></a>
                    </div>
                </div>

                <!-- Quick Connect -->
                <a href="https://wa.me/<?php echo htmlspecialchars(preg_replace('/\D+/', '', $site_phone)); ?>?text=<?php echo rawurlencode('Hi ' . $site_name . ', I have an inquiry about...'); ?>" target="_blank" rel="noopener noreferrer" class="contact-wa-card reveal reveal-delay-1">
                    <div class="contact-wa-icon"><i class="fa-brands fa-whatsapp"></i></div>
                    <div>
                        <strong>Chat on WhatsApp</strong>
                        <span>Average reply time: 2 minutes</span>
                    </div>
                    <i class="fa-solid fa-arrow-right contact-wa-arrow"></i>
                </a>
            </div>

            <!-- Form Column -->
            <div class="contact-form-col reveal reveal-delay-1">
                <div class="contact-form-card glass-card">
                    <div class="contact-form-header">
                        <h3>Send a Secure <em>Inquiry</em></h3>
                        <p>We respond to all inquiries within 2 business hours</p>
                    </div>
                    <form class="contact-form" action="api/contact.php" method="POST" id="contactForm" data-handled="1">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <div id="form-success" class="alert alert-success" style="display:none;">
                            <i class="fa-solid fa-circle-check"></i> Your inquiry has been sent! We'll respond within 2 hours.
                        </div>
                        <div id="form-error" class="alert alert-error" style="display:none;"></div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="contact_name">Full Name</label>
                                <div class="input-icon-wrap">
                                    <i class="fa-solid fa-user"></i>
                                    <input type="text" id="contact_name" name="name" required placeholder="Your full name">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="contact_email">Email Address</label>
                                <div class="input-icon-wrap">
                                    <i class="fa-solid fa-envelope"></i>
                                    <input type="email" id="contact_email" name="email" required placeholder="your@email.com">
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="contact_phone">Phone Number</label>
                                <div class="input-icon-wrap">
                                    <i class="fa-solid fa-phone"></i>
                                    <input type="tel" id="contact_phone" name="phone" placeholder="+92 3XX XXXXXXX">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="contact_subject">Subject</label>
                                <div class="input-icon-wrap">
                                    <i class="fa-solid fa-tag"></i>
                                    <select id="contact_subject" name="subject">
                                        <option value="">Select inquiry type</option>
                                        <option>Product Inquiry</option>
                                        <option>Custom Order</option>
                                        <option>Private Viewing</option>
                                        <option>After-Sales Service</option>
                                        <option>Partnership</option>
                                        <option>Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="contact_message">Your Message</label>
                            <textarea id="contact_message" name="message" rows="5" required placeholder="How may AURA assist you today? Please share as much detail as possible..."></textarea>
                        </div>
                        <button type="submit" id="contactSubmitBtn" class="btn btn-solid btn-full">
                            <i class="fa-solid fa-paper-plane"></i> Send Inquiry
                        </button>
                        <p class="contact-form-note"><i class="fa-solid fa-lock"></i> Your information is encrypted and kept strictly confidential.</p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── TRUST ROW ── -->
<section class="contact-trust-section" style="border-top:1px solid var(--border-color); padding:48px 0;">
    <div class="container">
        <div class="contact-trust-row">
            <?php $trust = [['fa-lock','Bank-Level Security','256-bit SSL encryption on all communications'],['fa-clock','Fast Response','Average first reply in under 2 hours'],['fa-shield-halved','Privacy First','Your data is never shared with third parties'],['fa-headset','Expert Staff','Certified gemologists & horologists on call']]; ?>
            <?php foreach ($trust as $t): ?>
            <div class="contact-trust-item reveal">
                <div class="contact-trust-icon"><i class="fa-solid <?php echo $t[0]; ?>"></i></div>
                <h4><?php echo $t[1]; ?></h4>
                <p><?php echo $t[2]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
document.getElementById('contactForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var btn = document.getElementById('contactSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending...';
    fetch('api/contact.php', {method:'POST',body:new FormData(this)})
        .then(r=>r.json())
        .then(d=>{
            document.getElementById('form-success').style.display = d.success ? 'flex' : 'none';
            var err = document.getElementById('form-error');
            err.style.display = d.success ? 'none' : 'flex';
            if (!d.success) {
                err.textContent = '';
                var icon = document.createElement('i');
                icon.className = 'fa-solid fa-circle-xmark';
                err.appendChild(icon);
                err.appendChild(document.createTextNode(' ' + (d.message || 'Error. Please try again.')));
            }
            if (d.success) this.reset();
        })
        .catch(()=>{
            document.getElementById('form-error').style.display='flex';
            document.getElementById('form-error').innerHTML='<i class="fa-solid fa-circle-xmark"></i> Connection error. Please try again.';
        })
        .finally(()=>{ btn.disabled=false; btn.innerHTML='<i class="fa-solid fa-paper-plane"></i> Send Inquiry'; });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
