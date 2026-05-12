<?php
require_once 'includes.php';

// Handle form submission if POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    processFormSubmission();
}

// Get application state
$state = getAppState();
extract($state);

renderHead('Submit a Cafe - Jodhpur Cafe Guide');
renderHeader('Submit a Cafe', 'Didn\'t find what you\'re looking for? Submit yours!', 'submit-page');
?>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="message message-<?php echo $messageType; ?>" role="alert" aria-live="polite">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Main Content -->
        <main class="main-content fade-in">
            <div class="submit-page-container">
                <div class="submit-form-card glass-card">
                    <h2>Recommend a Cafe</h2>
                    <p class="form-description">Help others discover amazing cafes in Jodhpur by sharing your favorite spots!</p>
                    
                    <form action="" method="POST" class="recommendation-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <fieldset>
                            <legend class="sr-only">Cafe Information</legend>
                            
                            <div class="form-group">
                                <label for="cafe_name">Cafe Name: <span class="required" aria-label="required">*</span></label>
                                <input type="text" id="cafe_name" name="cafe_name" required placeholder="Enter the cafe name" maxlength="100" aria-describedby="cafe_name_help">
                                <div id="cafe_name_help" class="form-help">Enter the official name of the cafe (max 100 characters)</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="vibe">Vibe: <span class="required" aria-label="required">*</span></label>
                                <select id="vibe" name="vibe" required aria-describedby="vibe_help">
                                    <option value="">Select a vibe...</option>
                                    <?php foreach (ALLOWED_VIBES as $vibe): ?>
                                        <option value="<?php echo $vibe; ?>"><?php echo ucfirst($vibe); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="vibe_help" class="form-help">Choose the atmosphere that best describes this cafe</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="short_description">Short Description: <span class="required" aria-label="required">*</span></label>
                                <input type="text" id="short_description" name="short_description" required placeholder="Brief description for cafe cards" maxlength="200" aria-describedby="short_description_help">
                                <div id="short_description_help" class="form-help">Brief description shown on homepage cards (max 200 characters)</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="detailed_description">Detailed Description: <span class="required" aria-label="required">*</span></label>
                                <textarea id="detailed_description" name="detailed_description" rows="4" required placeholder="Tell us about this cafe... What makes it special? What's the atmosphere like?" maxlength="1000" aria-describedby="detailed_description_help"></textarea>
                                <div id="detailed_description_help" class="form-help">Detailed description for individual cafe page (max 1000 characters)</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="address">Address: <span class="required" aria-label="required">*</span></label>
                                <input type="text" id="address" name="address" required placeholder="Full address of the cafe" maxlength="200" aria-describedby="address_help">
                                <div id="address_help" class="form-help">Complete address including area and city (max 200 characters)</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="rating">Rating: <span class="required" aria-label="required">*</span></label>
                                <input type="number" id="rating" name="rating" required placeholder="4.5" min="0" max="5" step="0.1" aria-describedby="rating_help">
                                <div id="rating_help" class="form-help">Rating from 0.0 to 5.0 (e.g., 4.5)</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number: <span class="required" aria-label="required">*</span></label>
                                <input type="tel" id="phone" name="phone" required placeholder="+91-291-264-1234" maxlength="20" aria-describedby="phone_help">
                                <div id="phone_help" class="form-help">Contact number with country code (max 20 characters)</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="hours">Operating Hours: <span class="required" aria-label="required">*</span></label>
                                <input type="text" id="hours" name="hours" required placeholder="7:00 AM - 11:00 PM" maxlength="50" aria-describedby="hours_help">
                                <div id="hours_help" class="form-help">Operating hours (e.g., 7:00 AM - 11:00 PM)</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="google_map_link">Google Maps Link: <span class="required" aria-label="required">*</span></label>
                                <input type="url" id="google_map_link" name="google_map_link" required placeholder="https://maps.google.com/?q=Cafe+Name+Jodhpur" aria-describedby="google_map_help">
                                <div id="google_map_help" class="form-help">Google Maps URL for the cafe location</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="photo_link">Cafe Photo Link: <span class="required" aria-label="required">*</span></label>
                                <input type="url" id="photo_link" name="photo_link" required placeholder="https://example.com/cafe-photo.jpg" aria-describedby="photo_link_help">
                                <div id="photo_link_help" class="form-help">URL to cafe's main photo image</div>
                            </div>
                        </fieldset>
                        
                        <div class="form-actions">
                            <button type="submit" class="submit-btn">Add Cafe</button>
                            <a href="index.php" class="back-btn">Back to Cafe Guide</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.recommendation-form');
            const submitBtn = document.querySelector('.submit-btn');
            
            if (form && submitBtn) {
                form.addEventListener('submit', function() {
                    submitBtn.classList.add('loading');
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Adding Cafe...';
                });
            }
        });
    </script>
<?php renderFooter(); ?>