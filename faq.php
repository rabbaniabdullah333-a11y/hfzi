<?php
require_once __DIR__ . '/config/config.php';

$faq_schema_items = [
    ['q' => 'Do you offer free delivery?', 'a' => 'Yes! We offer complimentary insured delivery on all orders across Pakistan. International shipping is also available.'],
    ['q' => 'How long does delivery take?', 'a' => 'Standard delivery takes 2–4 business days within Pakistan. Express delivery is available in major cities.'],
    ['q' => 'What is your return policy?', 'a' => 'We offer a 7-day hassle-free return policy for all unused items in original condition with packaging intact.'],
    ['q' => 'How do I know the products are authentic?', 'a' => 'Every product comes with a Certificate of Authenticity and holographic security verification.'],
    ['q' => 'Which payment methods do you accept?', 'a' => 'We accept Visa, Mastercard, PayPal, direct bank transfer, and Cash on Delivery (COD) across Pakistan.'],
    ['q' => 'Can I request a custom or bespoke order?', 'a' => 'Yes! We offer custom jewelry settings, personalized engraving, and bespoke requests via our concierge team.'],
    ['q' => 'How do I contact customer support?', 'a' => 'You can reach us via WhatsApp at +92 347 7128889, by email, or through our contact page with rapid response times.']
];

$seo_title = 'FAQ & Help Center — ' . ($site_name ?? 'LUXE SHOP');
$seo_description = 'Find verified answers to common questions about shipping, returns, product authenticity, payments, and support at ' . ($site_name ?? 'LUXE SHOP') . '.';
$seo_breadcrumbs = [['name' => 'FAQ', 'url' => 'faq.php']];
require_once __DIR__ . '/includes/header.php'; ?>

<!-- ── PAGE HERO ── -->
<section class="page-hero page-hero-sm">
    <div class="page-hero-bg" style="background:linear-gradient(135deg,#07070a 0%,#0c0c12 50%,#07070a 100%);"></div>
    <div class="page-hero-overlay"></div>
    <div class="container page-hero-content">
        <span class="eyebrow-tag reveal"><i class="fa-solid fa-circle-question"></i> Help Center</span>
        <h1 class="reveal reveal-delay-1">Frequently Asked <em>Questions</em></h1>
        <p class="reveal reveal-delay-2">Find answers to all common questions about our collections, shipping, returns, and authentication services.</p>
        <nav class="breadcrumb reveal reveal-delay-3">
            <a href="index.php">Home</a> <i class="fa-solid fa-chevron-right"></i> <span class="current">FAQ</span>
        </nav>
    </div>
</section>

<!-- ── FAQ SECTION ── -->
<section class="faq-page-section">
    <div class="container">
        <div class="faq-page-grid">

            <!-- Sidebar Nav -->
            <div class="faq-categories-nav reveal">
                <div style="font-size:.62rem;letter-spacing:3px;text-transform:uppercase;color:var(--text-muted);padding:0 16px 12px;font-weight:600;">Browse by Topic</div>
<?php
$faq_cats = [
    'shipping-delivery' => ['fa-truck-fast','Shipping & Delivery'],
    'returns-refunds' => ['fa-rotate-left','Returns & Refunds'],
    'authenticity-quality' => ['fa-certificate','Authenticity & Quality'],
    'products-collections' => ['fa-gem','Products & Collections'],
    'payments-security' => ['fa-credit-card','Payments & Security'],
    'customer-support' => ['fa-headset','Customer Support'],
];
$fci = 0; foreach ($faq_cats as $fslug => $fcat): ?>
<button class="faq-cat-btn <?php echo $fci===0?'active':''; ?>" onclick="scrollToFaq('<?php echo $fslug; ?>')">
    <i class="fa-solid <?php echo $fcat[0]; ?>"></i> <?php echo $fcat[1]; ?>
</button>
<?php $fci++; endforeach; ?>

                <!-- CTA -->
                <div style="margin-top:24px;padding:20px;background:var(--gold-light);border:1px solid rgba(212,175,55,.2);border-radius:12px;">
                    <div style="font-size:.75rem;font-weight:600;color:var(--gold);margin-bottom:8px;"><i class="fa-solid fa-headset"></i> Still need help?</div>
                    <p style="font-size:.72rem;color:var(--text-muted);margin-bottom:14px;line-height:1.7;">Our concierge team is available 7 days a week.</p>
                    <a href="contact.php" class="btn btn-sm btn-solid" style="width:100%;justify-content:center;">Contact Us</a>
                </div>
            </div>

            <!-- FAQ Content -->
            <div class="faq-content-area">
                <?php
                $faqs = [
                    'shipping-delivery' => ['Shipping & Delivery', [
                        ['Do you offer free delivery?','Yes! We offer complimentary insured delivery on all orders across Pakistan. International shipping is available — please contact our concierge for rates.'],
                        ['How long does delivery take?','Standard delivery takes 2–4 business days within Pakistan. Express same-day delivery is available in Karachi, Lahore, and Islamabad for orders placed before 12 PM.'],
                        ['Is my order insured during shipping?','Absolutely. Every AURA shipment is fully insured for its complete purchase value. Your pieces arrive in our signature presentation box with tamper-evident sealing.'],
                        ['Can I track my order?','Yes. Once your order ships, you receive a tracking number via SMS and email so you can monitor your delivery in real time.'],
                    ]],
                    'returns-refunds' => ['Returns & Refunds', [
                        ['What is your return policy?','We offer a 7-day hassle-free return policy for all unused items in original condition with packaging intact. Custom or engraved items are not eligible for return.'],
                        ['How do I initiate a return?','Simply contact our concierge team via WhatsApp or email within 7 days of delivery. We will arrange a free pickup from your address.'],
                        ['When will I receive my refund?','Refunds are processed within 3–5 business days after we receive and inspect the returned item. The amount is returned via your original payment method.'],
                    ]],
                    'authenticity-quality' => ['Authenticity & Quality', [
                        ['How do I know the products are authentic?','Every product at AURA comes with a Certificate of Authenticity and a holographic security tag. Our master horologists and GIA-certified gemologists personally verify each piece before dispatch.'],
                        ['What is your quality inspection process?','Our 47-point quality inspection covers movement accuracy, case finish, bracelet integrity, gem clarity, and packaging. Only 1 in 5 sourced pieces pass our standards.'],
                        ['Do Swiss watches come with warranty?','All Swiss timepieces carry a 5-year AURA service warranty, in addition to the manufacturer\'s warranty. Jewelry items carry a 1-year warranty against manufacturing defects.'],
                    ]],
                    'products-collections' => ['Products & Collections', [
                        ['Can I request a custom or bespoke order?','Yes! We offer bespoke engraving, custom strap selection, and custom diamond setting. Contact our atelier team to discuss your vision.'],
                        ['How often do you add new collections?','We curate and launch new collections monthly. Sign up for our newsletter to receive early access before public release.'],
                        ['Do you offer gift packaging?','Every order automatically comes in our signature AURA luxury gift box. For special occasions, we offer premium gift wrapping with a handwritten card at no extra charge.'],
                    ]],
                    'payments-security' => ['Payments & Security', [
                        ['Which payment methods do you accept?','We accept Visa, Mastercard, PayPal, bank transfer, and Cash on Delivery (COD) for orders within Pakistan.'],
                        ['Is my payment information secure?','Yes. Our checkout uses 256-bit SSL encryption, the same standard used by international banks. We never store your card details on our servers.'],
                        ['Can I pay in installments?','Yes! We offer 0% installment plans through select bank credit cards (3, 6, and 12 months). Contact us to check eligibility.'],
                    ]],
                    'customer-support' => ['Customer Support', [
                        ['What are your support hours?','Our concierge team is available Monday–Friday 10AM–8PM and Saturday by appointment. WhatsApp support responds within 2 minutes during business hours.'],
                        ['How do I contact support?','You can reach us via WhatsApp at ' . $site_phone . ', by email at ' . $site_email . ', or through our Contact page. We respond promptly during business hours.'],
                        ['Do you have a physical showroom?','Yes! Our location is ' . $site_address . '. Private viewings are available by appointment — contact us via WhatsApp.'],
                    ]],
                ];
                foreach ($faqs as $fslug => $fdata): ?>
                <div class="faq-group" id="faq-<?php echo $fslug; ?>">
                    <div class="faq-group-title"><i class="fa-solid fa-gem"></i> <?php echo htmlspecialchars($fdata[0]); ?></div>
                    <div class="faq-list">
                        <?php foreach ($fdata[1] as $idx => $item): ?>
                        <div class="faq-item reveal">
                            <button class="faq-trigger" onclick="this.closest('.faq-item').classList.toggle('open')">
                                <span><?php echo htmlspecialchars($item[0]); ?></span>
                                <i class="fa-solid fa-chevron-down faq-icon"></i>
                            </button>
                            <div class="faq-answer">
                                <p><?php echo htmlspecialchars($item[1]); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Still Need Help CTA -->
                <div class="about-cta-card glass-gold reveal" style="padding:40px 36px;text-align:center;">
                    <div style="font-size:2rem;color:var(--gold);margin-bottom:12px;"><i class="fa-solid fa-headset"></i></div>
                    <h3 style="font-size:1.4rem;font-weight:400;margin-bottom:10px;">Didn't find your <em style="font-style:italic;color:var(--gold);">answer?</em></h3>
                    <p style="color:var(--text-secondary);font-size:.88rem;margin-bottom:24px;">Our expert team is always happy to help with any questions about our collections or services.</p>
                    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                        <a href="https://wa.me/<?php echo htmlspecialchars(preg_replace('/\D+/', '', $site_phone)); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-solid"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
                        <a href="contact.php" class="btn"><i class="fa-solid fa-envelope"></i> Send Inquiry</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function scrollToFaq(slug) {
    document.querySelectorAll('.faq-cat-btn').forEach(function(b) { b.classList.remove('active'); });
    document.querySelectorAll('.faq-cat-btn').forEach(function(b) {
        b.classList.toggle('active', b.getAttribute('onclick').includes("'" + slug + "'"));
    });
    var el = document.getElementById('faq-' + slug);
    if (el) el.scrollIntoView({behavior:'smooth', block:'start'});
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>