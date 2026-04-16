<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'DavaoLux Support';
$db = getDB();
$user = currentUser();

if (!isset($_SESSION['chat_history'])) {
    $_SESSION['chat_history'] = [];
}
if (!isset($_SESSION['chat_welcome'])) {
    $_SESSION['chat_welcome'] = true;
}

function getBotResponse($message) {
    $msg = strtolower(trim($message));
    
    $rules = [
        // Greetings & Help
        '/\b(hello|hi|hey|start|help|good morning|good afternoon|good evening|greetings)\b/' => "Hello! 👋 Welcome to DavaoLux Support!\n\nI can help you with:\n\n📅 Booking - How to reserve a room\n💳 Payments - GCash, Maya, Card, Cash\n❌ Cancellation - Refund policies\n🏨 Amenities - Pools, spa, dining\n📍 Locations - Where our resorts are\n🛏️ Rooms - Room types & capacity\n📞 Contact - Get in touch with us\n\nWhat would you like to know about?",
        
        // Thanks
        '/\b(thank|thanks|appreciate|thx|tysm|ty)\b/' => "You're welcome! 😊 Is there anything else I can help you with? Feel free to ask about bookings, payments, amenities, or anything else about DavaoLux!",
        
        // Goodbye
        '/\b(bye|goodbye|exit|close|logout|signout|end)\b/' => "Thank you for contacting DavaoLux! 🌴 Have a wonderful day, and we hope to host you soon! Feel free to return anytime if you have more questions.",
        
        // Booking
        '/\b(how to book|book|booking|reserve|reservation|want to book|how do i book|process of booking|make a reservation|reserved|booking a room|reserve a room)\b/' => "Here's how to book a resort:\n\n**Step 1:** Go to our Resorts page and browse available properties\n**Step 2:** Select your preferred resort and room type\n**Step 3:** Choose your check-in and check-out dates\n**Step 4:** Complete the payment\n**Step 5:** Receive instant confirmation!\n\nYour booking is confirmed immediately after payment verification. Would you like to know about our payment methods or cancellation policy?",
        
        // Payments
        '/\b(payment|payments|pay|gcash|maya|card|cash|how to pay|methods|remit|transfer money|paypal|online pay)\b/' => "We accept multiple payment methods:\n\n💳 **GCash** - Popular e-wallet\n💳 **Maya (PayMaya)** - Another e-wallet option\n💳 **Credit/Debit Card** - Visa, Mastercard\n💵 **Cash** - Pay on-site at the resort\n\nAll transactions are secured with bank-grade encryption. Your payment will be verified before booking confirmation. Would you like to know about cancellation policies?",
        
        // Cancellation
        '/\b(cancel|cancellation|refund|money back|change booking|modify|reschedule|cancelled|terminat)\b/' => "Here's our cancellation policy:\n\n✅ **7+ days before check-in:** Free cancellation\n💰 **3-7 days before:** 50% refund\n❌ **Less than 3 days:** No refund\n\nTo cancel or modify your booking, visit 'My Bookings' in your account or contact our support team. Would you like me to help you with something else?",
        
        // Check-in
        '/\b(check in|check-in|arrival|early|late check|time to arrive|arriving)\b/' => "Check-in details:\n\n⏰ **Standard check-in:** 2:00 PM\n🌅 **Early check-in:** Available upon request (subject to availability)\n\nFor early check-in arrangements, please contact us before your arrival date. Would you like to know about our resorts or other services?",
        
        // Check-out
        '/\b(check out|check-out|departure|late checkout|time to leave|leaving)\b/' => "Check-out details:\n\n⏰ **Standard check-out:** 12:00 PM (noon)\n🌆 **Late check-out:** Available for additional fee (subject to availability)\n\nPlease inquire at the front desk or contact us if you need late check-out. Can I help you with anything else?",
        
        // Amenities
        '/\b(amenities|amenity|facilities|features|services|what do you have|included|offer|provides|available)\b/' => "Our resorts offer amazing amenities:\n\n🏊 **Swimming Pools** - Relax and unwind\n🍽️ **Restaurants & Bars** - Fine dining experiences\n💆 **Spa & Wellness** - Rejuvenate your body\n🏖️ **Beach Access** - Sun and sand fun\n📶 **Free WiFi** - Stay connected\n🅿️ **Parking** - Complimentary at most resorts\n🛎️ **Room Service** - In-room dining\n\nAmenities vary by resort. Which resort are you interested in?",
        
        // Locations
        '/\b(location|locations|where|address|directions|map|samal|davao city|how to get|get there|find you)\b/' => "Our resorts are all in beautiful Davao City:\n\n🌿 **Toril** - Eden Nature Park & Resort\n🏨 **Lanang** - Waterfront Insular Hotel\n🌊 **Panacan** - Azuela Cove Resort\n🏢 **Poblacion** - City center properties\n🌺 **Buhangin** - Garden & nature resorts\n\n🚗 **Getting Here:**\n- Airport transfers available (book in advance)\n- Grab/taxi readily available in Davao\n- Free parking at most properties\n\nWould you like details about a specific resort?",
        
        // Rooms
        '/\b(room|rooms|room type|suite|deluxe|standard|cottage|villa|accommodation|bed|bedroom|staying|stay)\b/' => "We offer various room types:\n\n🛏️ **Standard Room** - Perfect for solo travelers or couples\n🛋️ **Deluxe Room** - Enhanced comfort with premium amenities\n🏠 **Suites** - Spacious with separate living areas\n🏡 **Cottages/Villas** - Private accommodations, ideal for families\n\nEach resort has unique room options. What type of stay are you planning? (Couple getaway? Family vacation? Solo retreat?)",
        
        // Pricing
        '/\b(price|cost|fee|how much|rates|expensive|cheap|budget|cheap|affordable|nightly|daily rate)\b/' => "Our rooms range to fit different budgets:\n\n💰 **Budget-friendly:** ₱2,800 - ₱5,500/night\n💰💰 **Mid-range:** ₱5,500 - ₱10,000/night\n💰💰💰 **Luxury:** ₱10,000 - ₱22,000/night\n\nPrices include:\n- Room accommodation\n- Basic amenities\n- Access to common areas\n\n*Taxes and fees apply. Would you like to browse our resorts by price?*",
        
        // Contact
        '/\b(contact|phone|email|call|reach|customer service|support|help|talk to someone|real person|agent)\b/' => "Contact DavaoLux:\n\n📞 **Phone:** +63 82 123 4567\n📧 **Email:** hello@davaolux.ph\n💬 **Live Chat:** Available here!\n📍 **Address:** Davao City, Philippines\n\n⏰ **Phone Hours:** 8:00 AM - 10:00 PM (PHT)\n📧 **Email Response:** Within 4 hours\n\nI'm here to help! What else would you like to know?",
        
        // Pets
        '/\b(pets|pet|dog|cat|animal|bring|allow|furry)\b/' => "Pet policy information:\n\n🐾 Small pets may be allowed in select rooms\n💰 Additional pet fees may apply\n⛓️ Pets must be leashed in common areas\n♿ Service animals are always welcome\n\nPet policies vary by resort. Contact the specific resort directly to confirm their pet policy before booking. Would you like to know about any specific resort?",
        
        // Smoking
        '/\b(smoking|smoke|cigarette|vape|vaping|cigar|tobacco)\b/' => "Our smoking policy:\n\n🚭 All indoor areas are smoke-free\n🌿 Designated outdoor smoking areas available\n⚠️ Vaping is not permitted indoors\n\nPlease respect the non-smoking policy for the comfort of all guests. Thank you for your understanding!",
        
        // Weather
        '/\b(weather|rain|sunny|climate|when to visit|best time|season|hot|cold|temperature|humid)\b/' => "Davao Weather Guide:\n\n☀️ **January - May:** Dry season, perfect for beach activities\n🌧️ **June - December:** Rainy season, but still enjoyable\n🌡️ **Year-round temperature:** 25-35°C (77-95°F)\n\nDavao City enjoys pleasant weather most of the year! Would you like to plan a specific trip?",
        
        // Transport
        '/\b(transport|transfer|airport|shuttle|parking|car|taxi|ride|jeep|bus|vehicle|van|grab)\b/' => "Getting to our resorts:\n\n✈️ **Airport Transfer:** Arranged by resort (additional fee)\n🚌 **Shuttle Service:** Available at select resorts\n🚕 **Taxi/Grab:** Readily available in Davao\n🚗 **Car Rental:** Available in the city\n🅿️ **Parking:** Free at most resorts\n\nWe recommend booking airport transfers in advance. Would you like help planning your arrival?",
        
        // Special occasions
        '/\b(special|celebration|anniversary|birthday|honeymoon|romantic|diet|allergy|request|occasion|event)\b/' => "We love making special occasions memorable! 🎉\n\nDuring booking, you can add:\n\n💕 Late/early check-in requests\n🎂 Birthday or anniversary celebrations\n🥗 Dietary requirements\n🛏️ Room preferences (high floor, quiet room, etc)\n⏰ Early wake-up calls\n\nContact our support team for custom arrangements. What special occasion are you planning for?",
        
        // WiFi
        '/\b(wifi|wifi|internet|connection|broadband|data)\b/' => "Internet & WiFi:\n\n📶 **Free WiFi** is available at all our resorts\n⚡ High-speed connections in rooms and public areas\n\nStay connected while you relax! Is there anything else you'd like to know?",
        
        // Beach
        '/\b(beach|beachfront|sea|ocean|sand|coast|shore|wave)\b/' => "Beach & Ocean Access:\n\n🏖️ Several of our resorts offer direct beach access\n🌊 Beautiful views of Davao Gulf\n🏊 Some resorts have infinity pools overlooking the sea\n\nBeach amenities vary by resort. Samal Island (nearby) offers pristine beaches too! Would you like beachfront recommendations?",
        
        // Food
        '/\b(food|restaurant|dining|eat|breakfast|lunch|dinner|buffet|meal|cuisine|hunger|hungry|cook)\b/' => "Dining at our resorts:\n\n🍽️ **On-site Restaurants** - Various cuisines\n🍹 **Bars & Lounges** - Refreshing drinks\n🛎️ **Room Service** - Dine in comfort\n🥘 **Local Cuisine** - Authentic Filipino dishes\n\nMost resorts offer buffet breakfast. Dining experiences vary by property. What type of cuisine are you interested in?",
        
        // Spa
        '/\b(spa|massage|wellness|treatment|relax|hilot|healing|body scrub|facial)\b/' => "Spa & Wellness:\n\n💆 Many of our resorts feature spa services\n🧖 Professional massage therapies\n🌿 Natural wellness treatments\n\nSpa services vary by resort. Some offer traditional Filipino hilot massage. Would you like spa recommendations?",
        
        // Family
        '/\b(kids|children|family|family-friendly|child|baby|toddler|young|kid)\b/' => "Family-Friendly Stays:\n\n👶 **Kids Stay Free** - At most properties\n🏊 **Family Pools** - Safe swimming areas\n🎮 **Activities** - Kid-friendly programs\n🛏️ **Family Rooms** - Spacious accommodations\n\nOur resorts welcome families! Some offer kids' clubs and supervised activities. What age are your children?",
        
        // Couples
        '/\b(couple|romantic|honeymoon|anniversary|love|partner|date night|two person)\b/' => "Romantic Getaways 💑\n\nPerfect for couples looking for intimacy:\n\n🌅 **Private beach areas** for sunset viewing\n🍷 **Romantic dinners** by the shore\n💆 **Couples spa packages**\n🏡 **Private villas & cottages**\n\nMany guests celebrate honeymoons and anniversaries with us. We can arrange special surprises! Want romantic resort recommendations?",
        
        // Complaints
        '/\b(problem|issue|complaint|wrong|bad|terrible|disappointed|not happy|error|bug|broken|failed)\b/' => "I'm sorry to hear you're having an issue 😔\n\nPlease tell me more about your concern:\n\n📧 Email: hello@davaolux.ph\n📞 Phone: +63 82 123 4567\n\nWe take feedback seriously and want to make things right. Your satisfaction is our priority.",
        
        // Pool
        '/\b(pool|pools|swim|swimming|water)\b/' => "Pool Information:\n\n🏊 All our resorts feature swimming pools!\n🌡️ Some pools are heated\n🌙 Select resorts have night swimming\n👶 Kids pools available at family resorts\n\nPool hours and availability vary by resort. Would you like to know about specific pool amenities?",
        
        // Reviews/Ratings
        '/\b(review|reviews|rating|ratings|star|testimonial|feedback|experience)\b/' => "Guest Reviews:\n\n⭐ Our resorts have excellent ratings (4.5-4.9 stars)\n💬 Guests love our:\n- Friendly staff\n- Clean facilities\n- Beautiful locations\n- Great value for money\n\nVisit individual resort pages to read detailed guest reviews! Would you like resort recommendations based on guest favorites?",
        
        // Security/Safety
        '/\b(security|safe|safety|secure|guard|cctv|emergency|lost|crime)\b/' => "Safety & Security:\n\n🔒 24/7 security at all resorts\n📹 CCTV surveillance in public areas\n🛡️ In-room safes available\n🚨 Emergency protocols in place\n🏥 First aid kits on property\n\nYour safety is our priority! Is there anything specific you'd like to know?",
    ];
    
    foreach ($rules as $pattern => $response) {
        if (preg_match($pattern, $msg)) {
            return $response;
        }
    }
    
    // Check for resort names
    $resortNames = ['eden', 'waterfront', 'insular', 'azuela', 'cove', 'garden'];
    foreach ($resortNames as $name) {
        if (strpos($msg, $name) !== false) {
            return "Great choice! 🌟 For specific details about a resort like pricing, amenities, or room availability, please visit our Resorts page or ask about a specific topic (booking, cancellation, etc.)";
        }
    }
    
    return "I'm not quite sure I understood that. 🤔\n\nHere are things I can help you with:\n\n📅 **Booking** - How to reserve\n💳 **Payments** - Methods & pricing\n❌ **Cancellation** - Refunds\n🏨 **Amenities** - What we offer\n📍 **Locations** - Where we are\n🛏️ **Rooms** - Types & capacity\n📞 **Contact** - Get in touch\n\nCould you try rephrasing your question?";
}

$botResponse = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message']) && !empty(trim($_POST['message']))) {
    $userMessage = trim($_POST['message']);
    $botResponse = getBotResponse($userMessage);
    $_SESSION['chat_history'][] = ['user' => $userMessage, 'bot' => $botResponse];
    $_SESSION['chat_welcome'] = false;
}

if (isset($_POST['clear'])) {
    $_SESSION['chat_history'] = [];
    $_SESSION['chat_welcome'] = true;
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

include __DIR__ . '/includes/header.php';
?>

<style>
.chat-page { max-width: 800px; margin: 0 auto; padding: 40px 20px; }
.chat-container { background: var(--bg2); border-radius: 24px; border: 1px solid var(--border); overflow: hidden; box-shadow: 0 24px 80px rgba(0,0,0,.5), 0 0 60px rgba(45,212,191,.05); }
.chat-header { background: linear-gradient(135deg, var(--teal), var(--teal3)); padding: 28px 32px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
.chat-header-info { display: flex; align-items: center; gap: 20px; }
.chat-avatar { width: 60px; height: 60px; background: rgba(0,0,0,.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; border: 2px solid rgba(0,0,0,.2); }
.chat-header-text h2 { color: #000; font-size: 22px; margin: 0; font-family: var(--font-display); letter-spacing: .05em; text-transform: uppercase; }
.chat-header-text p { color: rgba(0,0,0,.65); font-size: 14px; margin: 4px 0 0; font-weight: 400; }
.clear-btn { background: rgba(0,0,0,.15); border: none; padding: 10px 20px; border-radius: 8px; color: #000; cursor: pointer; font-size: 13px; font-weight: 600; transition: background .2s; letter-spacing: .02em; }
.clear-btn:hover { background: rgba(0,0,0,.25); }
.chat-messages { min-height: 350px; max-height: 500px; overflow-y: auto; padding: 28px; display: flex; flex-direction: column; gap: 24px; background: var(--bg); }
.msg { max-width: 80%; padding: 18px 24px; border-radius: 20px; font-size: 15px; line-height: 1.75; white-space: pre-line; animation: fadeIn .4s ease; font-weight: 400; letter-spacing: .01em; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
.msg-bot { background: var(--bg3); color: var(--text); align-self: flex-start; border-bottom-left-radius: 6px; border: 1px solid var(--border); }
.msg-user { background: linear-gradient(135deg, var(--teal), var(--teal3)); color: #000; align-self: flex-end; border-bottom-right-radius: 6px; font-weight: 500; }
.chat-input-area { padding: 24px; background: var(--bg2); border-top: 1px solid var(--border); }
.chat-form { display: flex; gap: 14px; }
.chat-form input { flex: 1; background: var(--bg3); border: 1px solid var(--border2); border-radius: 14px; padding: 16px 20px; font-size: 15px; color: var(--text); font-family: var(--font-body); transition: border-color .3s, box-shadow .3s; letter-spacing: .01em; }
.chat-form input:focus { outline: none; border-color: var(--teal); box-shadow: 0 0 0 3px rgba(45,212,191,.15); }
.chat-form input::placeholder { color: var(--text4); }
.chat-form button { width: 54px; height: 54px; background: linear-gradient(135deg, var(--teal), var(--teal3)); border: none; border-radius: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .3s; }
.chat-form button:hover { transform: scale(1.05); box-shadow: 0 6px 24px rgba(45,212,191,.4); }
.chat-form button svg { width: 24px; height: 24px; fill: #000; }
.quick-topics { margin-top: 40px; }
.quick-topics h3 { font-family: var(--font-display); font-size: 18px; margin-bottom: 20px; color: var(--text); text-transform: uppercase; letter-spacing: .1em; }
.topics-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; }
.topic-btn { background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 20px 16px; cursor: pointer; transition: all .3s; text-align: center; display: block; }
.topic-btn:hover { border-color: var(--teal); transform: translateY(-3px); box-shadow: 0 12px 32px rgba(0,0,0,.4), 0 0 20px rgba(45,212,191,.1); }
.topic-btn input { display: none; }
.topic-icon { font-size: 32px; margin-bottom: 10px; }
.topic-label { font-size: 13px; font-weight: 600; color: var(--text); letter-spacing: .03em; text-transform: uppercase; }
</style>

<section class="page-pad">
  <div class="container">
    <div class="chat-page">
      
      <div class="chat-container">
        <div class="chat-header">
          <div class="chat-header-info">
            <div class="chat-avatar">💬</div>
            <div class="chat-header-text">
              <h2>Support Center</h2>
              <p>DavaoLux • Here to assist 24/7</p>
            </div>
          </div>
          <form method="POST"><button type="submit" name="clear" class="clear-btn">Clear Chat</button></form>
        </div>
        
        <div class="chat-messages" id="chatMessages">
          <?php if ($_SESSION['chat_welcome']): ?>
            <div class="msg msg-bot">Hello! 👋 Welcome to DavaoLux Support!\n\nI can help you with:\n\n📅 Booking - How to reserve a room\n💳 Payments - GCash, Maya, Card, Cash\n❌ Cancellation - Refund policies\n🏨 Amenities - Pools, spa, dining\n📍 Locations - Where our resorts are\n🛏️ Rooms - Room types & capacity\n📞 Contact - Get in touch with us\n\nWhat would you like to know about?</div>
          <?php endif; ?>
          
          <?php foreach ($_SESSION['chat_history'] as $chat): ?>
            <div class="msg msg-user"><?= htmlspecialchars($chat['user']) ?></div>
            <div class="msg msg-bot"><?= htmlspecialchars($chat['bot']) ?></div>
          <?php endforeach; ?>
        </div>
        
        <div class="chat-input-area">
          <form class="chat-form" method="POST" id="chatForm">
            <input type="text" name="message" placeholder="Type your message..." autocomplete="off" autofocus id="chatInput">
            <button type="submit">
              <svg viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
            </button>
          </form>
        </div>
      </div>
      
      <div class="quick-topics">
        <h3>Quick Topics</h3>
        <div class="topics-grid">
          <button type="submit" form="topic-form-booking" class="topic-btn"><div class="topic-icon">📅</div><div class="topic-label">Booking</div></button>
          <button type="submit" form="topic-form-payment" class="topic-btn"><div class="topic-icon">💳</div><div class="topic-label">Payments</div></button>
          <button type="submit" form="topic-form-cancel" class="topic-btn"><div class="topic-icon">❌</div><div class="topic-label">Cancel</div></button>
          <button type="submit" form="topic-form-amenities" class="topic-btn"><div class="topic-icon">🏨</div><div class="topic-label">Amenities</div></button>
          <button type="submit" form="topic-form-location" class="topic-btn"><div class="topic-icon">📍</div><div class="topic-label">Locations</div></button>
          <button type="submit" form="topic-form-rooms" class="topic-btn"><div class="topic-icon">🛏️</div><div class="topic-label">Rooms</div></button>
          <button type="submit" form="topic-form-contact" class="topic-btn"><div class="topic-icon">📞</div><div class="topic-label">Contact</div></button>
          <button type="submit" form="topic-form-price" class="topic-btn"><div class="topic-icon">💰</div><div class="topic-label">Pricing</div></button>
        </div>
      </div>
      
      <form id="topic-form-booking" method="POST" style="display:none;"><input type="hidden" name="message" value="How do I book a resort?"></form>
      <form id="topic-form-payment" method="POST" style="display:none;"><input type="hidden" name="message" value="What payment methods?"></form>
      <form id="topic-form-cancel" method="POST" style="display:none;"><input type="hidden" name="message" value="Cancellation policy?"></form>
      <form id="topic-form-amenities" method="POST" style="display:none;"><input type="hidden" name="message" value="What amenities?"></form>
      <form id="topic-form-location" method="POST" style="display:none;"><input type="hidden" name="message" value="Where are your resorts?"></form>
      <form id="topic-form-rooms" method="POST" style="display:none;"><input type="hidden" name="message" value="Room types?"></form>
      <form id="topic-form-contact" method="POST" style="display:none;"><input type="hidden" name="message" value="Contact support"></form>
      <form id="topic-form-price" method="POST" style="display:none;"><input type="hidden" name="message" value="Prices and rates?"></form>
      
    </div>
  </div>
</section>

<script>
const chatMessages = document.getElementById('chatMessages');
chatMessages.scrollTop = chatMessages.scrollHeight;
document.getElementById('chatForm').addEventListener('submit', function() {
    setTimeout(function() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }, 100);
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
