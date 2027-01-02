<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-grid">

            <!-- 1. Brand & Socials (Full width on mobile, 4 cols on desktop) -->
            <div class="footer-brand">
                <a class="brand-logo">
                    <img src="<?php echo $homepage; ?>assets/images/logo.png">
                    <span><?php echo $brand_name; ?></span>
                </a>
                <p class="brand-tagline">
                    Trustworthy sellers. Customer protection. 
                    Making online trading safer and convenient.
                </p>
                <div class="social-links">
                    <a href="" aria-label="whatsapp" class="social-link whatsapp">
                        <i class="ri-whatsapp-line"></i>
                    </a>
                    <a href="" aria-label="Facebook" class="social-link facebook">
                        <i class="ri-facebook-fill"></i>
                    </a>
                    <a href="" aria-label="Instagram" class="social-link instagram">
                        <i class="ri-instagram-line"></i>
                    </a>
                    <a href="" aria-label="X" class="social-link x">
                        <i class="ri-twitter-x-line"></i>
                    </a>
                    <a href="" aria-label="LinkedIn" class="social-link linkedin">
                        <i class="ri-linkedin-fill"></i>
                    </a>
                </div>
            </div>
            <div class="footer-col">
                <h3 class="footer-heading">Navigation</h3>
                <ul class="footer-list">
                    <li>
                        <a href="<?php echo $homepage; ?>" class="footer-link">
                            <i class="ri-store-2-line"></i>
                            <span>Marketplace</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $homepage; ?>new_listing/" class="footer-link">
                            <i class="ri-add-circle-line"></i>
                            <span>List Item</span>
                        </a>
                    </li>
                    <li>
                        <a class="footer-link">
                            <i class="ri-megaphone-line"></i>
                            <span>Promote Item</span>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="footer-col">
                <h3 class="footer-heading">Account</h3>
                <ul class="footer-list">
                    <li>
                        <a href="<?php echo $homepage; ?>profile/" class="footer-link">
                            <i class="ri-user-3-line"></i>
                            <span>Profile</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $homepage; ?>security/" class="footer-link">
                            <i class="ri-settings-3-line"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                    <li>
                        <?php if ($logged_in) { ?>
                        <a href="<?php echo $homepage; ?>logout/" class="footer-link">
                            <i class="ri-logout-box-r-line"></i>
                            <span>Logout</span>
                        </a>
                        <?php } else { ?>
                        <a href="<?php echo $homepage; ?>login/" class="footer-link">
                            <i class="ri-login-box-line"></i>
                            <span>Login</span>
                        </a>
                        <?php } ?>
                    </li>
                </ul>
            </div>
            <div class="footer-col">
                <h3 class="footer-heading">Help</h3>
                <ul class="footer-list">
                    <li>
                        <a href="<?php echo $homepage; ?>about/" class="footer-link">
                            <i class="ri-information-line"></i>
                            <span>About Us</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $homepage; ?>complaint/" class="footer-link">
                            <i class="ri-flag-line"></i>
                            <span>Complaint</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $homepage; ?>terms_and_conditions/" class="footer-link">
                            <i class="ri-file-text-line"></i>
                            <span>Terms & Conditions</span>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="footer-col">
                <h3 class="footer-heading">Contact</h3>
                <ul class="footer-list">
                    <li>
                        <a href="mailto:support@winamarketplace.com" title="support@winamarketplace.com" class="footer-link">
                            <i class="ri-mail-line"></i>
                            <span>Email Us</span>
                        </a>
                    </li>
                    <li>
                        <a href="tel:0772041411" class="footer-link">
                            <i class="ri-phone-line"></i>
                            <span>+26 077 204 1411</span>
                        </a>
                    </li>
                    <li class="footer-static-item">
                        <i class="ri-map-pin-line"></i>
                        <span>Lusaka, Zambia</span>
                    </li>
                </ul>
            </div>

        </div>
    </div>
    <div class="footer-bottom">
        <div class="footer-bottom-inner">
            <div class="legal-links">
                <a href="<?php echo $homepage; ?>privacy_policy/">Privacy Policy</a>
                <span>•</span>
                <a href="<?php echo $homepage; ?>terms_and_conditions/">Terms of Service</a>
            </div>
            <p class="copyright">
                &copy; <?php echo date("Y"); ?> <?php echo $brand_name; ?> - A product of Steve M General Dealers. All rights reserved.
            </p>
        </div>
    </div>
</footer>