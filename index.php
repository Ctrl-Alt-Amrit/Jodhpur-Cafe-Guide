<?php
require_once 'includes.php';

// Get application state
$state = getAppState();
extract($state);

renderHead();
renderHeader('Jodhpur Cafe Vibe Explorer', 'Discover the unique atmosphere of Jodhpur\'s finest cafes', $bodyClass);
?>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="message message-<?php echo $messageType; ?>" role="alert" aria-live="polite">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Main Content -->
        <main class="main-content fade-in" id="main-content">
            <?php if (!$selectedCafe): ?>
            <div class="cafes-grid" role="grid" aria-label="Cafe listings" aria-live="polite">
                <?php foreach ($cafes as $cafe): ?>
                    <article class="cafe-card glass-card" data-vibe="<?php echo $cafe['vibe']; ?>" role="gridcell" tabindex="0" aria-label="<?php echo htmlspecialchars($cafe['name']); ?> - <?php echo htmlspecialchars($cafe['short_description']); ?>">
                        <div class="cafe-image">
                            <?php if (!empty($cafe['photo_link'])): ?>
                                <img src="<?php echo htmlspecialchars($cafe['photo_link']); ?>" alt="<?php echo htmlspecialchars($cafe['name']); ?>" class="cafe-photo" loading="lazy" referrerpolicy="no-referrer">
                            <?php else: ?>
                                <div class="image-placeholder" aria-hidden="true">
                                    <span class="cafe-initial"><?php echo strtoupper(substr($cafe['name'], 0, 1)); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="cafe-info">
                            <h3 class="cafe-name"><?php echo htmlspecialchars($cafe['name']); ?></h3>
                            <div class="cafe-rating-small" role="img" aria-label="Rating: <?php echo htmlspecialchars($cafe['rating']); ?> out of 5 stars">
                                <span class="rating-stars" aria-hidden="true"><?php echo str_repeat('★', floor($cafe['rating'])); ?><?php echo ($cafe['rating'] - floor($cafe['rating']) >= 0.5) ? '☆' : ''; ?></span>
                                <span class="rating-value"><?php echo htmlspecialchars($cafe['rating']); ?></span>
                            </div>
                            <p class="cafe-description"><?php echo htmlspecialchars($cafe['short_description']); ?></p>
                            <div class="cafe-footer">
                                <div class="vibe-badge vibe-<?php echo $cafe['vibe']; ?>" aria-label="<?php echo ucfirst($cafe['vibe']); ?> atmosphere">
                                    <?php echo ucfirst($cafe['vibe']); ?> Vibe
                                </div>
                                <a href="?cafe=<?php echo urlencode($cafe['name']); ?>" class="explore-btn" aria-label="Explore <?php echo htmlspecialchars($cafe['name']); ?> cafe details" role="button">
                                    Explore Vibe
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($selectedCafe): ?>
                <article class="selected-cafe-detail glass-card">
                    <nav class="back-to-list" aria-label="Navigation">
                        <a href="index.php" class="back-btn" aria-label="Return to cafe listings">← Back to All Cafes</a>
                    </nav>
                    
                    <!-- Cafe Header Section -->
                    <div class="detail-card">
                        <div class="detail-image">
                            <?php if (!empty($selectedCafe['photo_link'])): ?>
                                <img src="<?php echo htmlspecialchars($selectedCafe['photo_link']); ?>" alt="<?php echo htmlspecialchars($selectedCafe['name']); ?>" class="cafe-main-photo" loading="lazy" referrerpolicy="no-referrer">
                            <?php else: ?>
                                <div class="image-placeholder">
                                    <span class="cafe-initial"><?php echo strtoupper(substr($selectedCafe['name'], 0, 1)); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="detail-info">
                            <h2 class="detail-name"><?php echo htmlspecialchars($selectedCafe['name']); ?></h2>
                            <div class="cafe-rating">
                                <div class="stars">
                                    <?php 
                                    $rating = floatval($selectedCafe['rating']);
                                    $fullStars = floor($rating);
                                    $hasHalfStar = ($rating - $fullStars) >= 0.5;
                                    
                                    for ($i = 0; $i < $fullStars; $i++) {
                                        echo '<span class="star">★</span>';
                                    }
                                    if ($hasHalfStar) {
                                        echo '<span class="star half">☆</span>';
                                    }
                                    $emptyStars = 5 - $fullStars - ($hasHalfStar ? 1 : 0);
                                    for ($i = 0; $i < $emptyStars; $i++) {
                                        echo '<span class="star empty">☆</span>';
                                    }
                                    ?>
                                </div>
                                <span class="rating-value"><?php echo htmlspecialchars($selectedCafe['rating']); ?></span>
                                <span class="rating-count">(127 reviews)</span>
                            </div>
                            <div class="vibe-badge vibe-<?php echo $selectedCafe['vibe']; ?>">
                                <?php echo ucfirst($selectedCafe['vibe']); ?> Vibe
                            </div>
                        </div>
                    </div>

                    <!-- Unified Cafe Information Section -->
                    <div class="unified-info-section">
                        <h3>About This Cafe</h3>
                        <div class="unified-content">
                            <div class="cafe-description">
                                <p><?php echo htmlspecialchars($selectedCafe['detailed_description']); ?></p>
                            </div>
                            
                            <div class="cafe-details">
                                <div class="detail-item">
                                    <span class="detail-icon">📍</span>
                                    <span class="detail-text"><?php echo htmlspecialchars($selectedCafe['address']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">📞</span>
                                    <span class="detail-text"><?php echo htmlspecialchars($selectedCafe['phone']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">🕒</span>
                                    <span class="detail-text"><?php echo htmlspecialchars($selectedCafe['hours']); ?></span>
                                </div>
                            </div>
                            
                            <div class="action-buttons">
                                <a href="tel:<?php echo htmlspecialchars($selectedCafe['phone']); ?>" class="contact-btn">
                                    <span class="btn-icon">📞</span>
                                    Contact Cafe
                                </a>
                                <a href="<?php echo htmlspecialchars($selectedCafe['google_map_link']); ?>" target="_blank" class="map-btn">
                                    <span class="btn-icon">🗺️</span>
                                    View on Google Maps
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Photo Gallery Section -->
                    <div class="photo-gallery-section">
                        <h3>Gallery</h3>
                        <div class="photo-gallery">
                            <?php if (!empty($selectedCafe['photo_link'])): ?>
                                <div class="photo-item">
                                    <img src="<?php echo htmlspecialchars($selectedCafe['photo_link']); ?>" alt="<?php echo htmlspecialchars($selectedCafe['name']); ?>" class="gallery-photo" loading="lazy" referrerpolicy="no-referrer">
                                </div>
                            <?php endif; ?>
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <div class="photo-item">
                                    <div class="photo-placeholder">
                                        <span class="photo-icon">📸</span>
                                        <span class="photo-text">Add More Photos</span>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </article>
            <?php endif; ?>
        </main>

        <!-- Submit Button Section -->
        <section class="submit-section glass-card">
            <div class="submit-container">
                <h3>Didn't find what you're looking for?</h3>
                <p>Help us grow our collection by submitting your favorite cafe!</p>
                <a href="submit_form.php" class="submit-link-btn">Submit Yours</a>
            </div>
        </section>

    <script>
        // Enhanced keyboard navigation for cafe cards
        document.addEventListener('DOMContentLoaded', function() {
            const cafeCards = document.querySelectorAll('.cafe-card');
            
            cafeCards.forEach(card => {
                card.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        const exploreBtn = card.querySelector('.explore-btn');
                        if (exploreBtn) {
                            exploreBtn.click();
                        }
                    }
                });
            });
            
            // Skip to main content functionality
            const skipLink = document.createElement('a');
            skipLink.href = '#main-content';
            skipLink.textContent = 'Skip to main content';
            skipLink.className = 'skip-link';
            
            skipLink.addEventListener('focus', function() {
                this.classList.add('skip-link-active');
            });
            
            skipLink.addEventListener('blur', function() {
                this.classList.remove('skip-link-active');
            });
            
            document.body.insertBefore(skipLink, document.body.firstChild);
        });
    </script>
<?php renderFooter(); ?>