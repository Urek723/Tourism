
let chatbotOpen = false;


let tupiKnowledge = {
    greetings:     [],
    tourist_spots: {},
    activities:    {},
    travel_info:   {},
    categories:    [],
};

let knowledgeLoaded = false;

// Hardcoded fallback used only if fetch fails
const tupiKnowledgeFallback = {
    greetings: [
        "Hello! I'm your Tupi Tourism Assistant. How can I help you explore the wonders of Tupi, South Cotabato today?",
        "Hi there! Welcome to Tupi Tourism Information. What amazing destinations would you like to discover?",
        "Greetings! I'm here to help you plan your perfect adventure in beautiful Tupi, South Cotabato - home to stunning lakes, waterfalls, and rich T'boli culture."
    ],
    tourist_spots: {
        "lake_sebu": { text: "Lake Sebu is the crown jewel of Tupi tourism! This pristine mountain lake sits at 1,000 meters above sea level and is home to the indigenous T'boli people." },
        "seven_falls": { text: "The Seven Falls (Hikong Alu) is a spectacular series of waterfalls cascading down the mountainside near Lake Sebu. Adventure seekers can experience the South Cotabato Zipline - one of the longest dual ziplines in Asia at 1.4 kilometers!" },
        "tboli_community": { text: "Immerse yourself in the rich cultural heritage of the T'boli people. Famous for their intricate T'nalak weaving using abaca fibers, traditional brass work, and colorful beadwork." },
        "punta_isla": { text: "Punta Isla Lake Resort is a premier lakeside destination offering comfortable accommodations with stunning Lake Sebu views." },
        "strawberry_farm": { text: "Experience agritourism at its finest in Tupi's cool mountain climate! Visit local strawberry farms where you can pick your own fresh, sweet strawberries." },
    },
    activities: {
        "boat_riding": "Experience the tranquility of Lake Sebu with traditional boat rides aboard colorful bancas (outrigger boats).",
        "zipline": "Get your adrenaline pumping with the South Cotabato Zipline adventure! At 1.4 kilometers long and reaching speeds up to 90 kph.",
        "cultural_tours": "Join guided cultural immersion tours with the T'boli community.",
        "hiking": "Explore diverse hiking trails ranging from easy lakeside walks to challenging mountain treks.",
        "photography": "Tupi is a photographer's paradise! Capture the golden hour reflections on Lake Sebu.",
    },
    travel_info: {
        "best_time":     "The ideal time to visit Tupi is during the dry season from December to May.",
        "getting_there": "From General Santos City: Take a bus or van to Surallah (1.5 hours), then a habal-habal or tricycle to Lake Sebu (30 minutes).",
        "accommodation": "Choose from Punta Isla Lake Resort, GreenBox Inn, Lake Sebu Lodges, or traditional T'boli homestays.",
        "what_to_bring": "Bring: Comfortable hiking shoes, light waterproof jacket, warm clothes, camera, sunscreen, insect repellent, and cash.",
        "local_food":    "Must-try: Fresh tilapia, T'boli traditional foods like tinagtag, local coffee, fresh strawberries, and kakanin.",
    },
    categories: [],
};

// ── Load knowledge from DB on page load ───────────────────────────────────────
function loadKnowledge() {
    fetch('get_chatbot_knowledge.php')
        .then(res => res.json())
        .then(data => {
            if (data.error) throw new Error(data.error);

            tupiKnowledge.greetings     = data.greetings     || tupiKnowledgeFallback.greetings;
            tupiKnowledge.tourist_spots = data.tourist_spots || tupiKnowledgeFallback.tourist_spots;
            tupiKnowledge.travel_info   = data.travel_info   || tupiKnowledgeFallback.travel_info;
            tupiKnowledge.categories    = data.categories    || [];

            // Activities remain hardcoded (no DB table for them)
            tupiKnowledge.activities    = tupiKnowledgeFallback.activities;

            knowledgeLoaded = true;
        })
        .catch(() => {
            // Fetch failed — use full fallback silently
            tupiKnowledge    = tupiKnowledgeFallback;
            knowledgeLoaded  = true;
        });
}

// ── Updated generateResponse to use dynamic tourist_spots ─────────────────────
function generateResponse(userMessage) {
    const message = userMessage.toLowerCase();

    // Greetings
    if (/hi|hello|hey/.test(message)) {
        return getRandomResponse(tupiKnowledge.greetings);
    }

    // Match tourist spots dynamically from DB keys and titles
    for (const [key, spot] of Object.entries(tupiKnowledge.tourist_spots)) {
        const spotTitle = (spot.title || key).toLowerCase().replace(/_/g, ' ');
        if (message.includes(spotTitle) || message.includes(key.replace(/_/g, ' '))) {
            let response = spot.text;
            // Append recent reviews if available
            if (spot.reviews && spot.reviews.length > 0) {
                response += '\n\n💬 Recent Reviews:';
                spot.reviews.forEach(r => {
                    response += `\n• "${r.review}" — ${r.reviewer} (${r.rate}⭐)`;
                });
            }
            return response;
        }
    }

    // Activities (still hardcoded)
    if (/boat|boating/.test(message))                              return tupiKnowledge.activities.boat_riding;
    if (/zipline|zip line|adventure/.test(message))               return tupiKnowledge.activities.zipline;
    if (/cultural tour|tradition/.test(message))                  return tupiKnowledge.activities.cultural_tours;
    if (/hiking|trekking|trail/.test(message))                    return tupiKnowledge.activities.hiking;
    if (/photo|picture|instagram/.test(message))                  return tupiKnowledge.activities.photography;

    // Travel info
    if (/best time|when to visit|weather/.test(message))          return tupiKnowledge.travel_info.best_time     || '';
    if (/how to get|get there|bus|van/.test(message))             return tupiKnowledge.travel_info.getting_there || '';
    if (/hotel|accommodation|stay|lodge/.test(message))           return tupiKnowledge.travel_info.accommodation || '';
    if (/what to bring|pack|prepare/.test(message))               return tupiKnowledge.travel_info.what_to_bring || '';
    if (/food|eat|restaurant|delicac/.test(message))              return tupiKnowledge.travel_info.local_food    || '';

    // List all spots from DB
    if (/tourist spot|attraction|places to visit|what to see/.test(message)) {
        const spots = Object.values(tupiKnowledge.tourist_spots)
            .map(s => `• ${s.title || s}`)
            .join('\n');
        return `🏞️ Here are the tourist destinations in Tupi:\n\n${spots}\n\nAsk me about any of these for more details!`;
    }

    // List categories from DB
    if (/categor|type of|kind of/.test(message) && tupiKnowledge.categories.length > 0) {
        const cats = tupiKnowledge.categories.map(c => `• ${c.name}`).join('\n');
        return `🏷️ We have destinations in these categories:\n\n${cats}\n\nWhich interests you?`;
    }

    if (/activities|what to do|fun/.test(message)) {
        return "🎯 Amazing activities in Tupi: peaceful boat riding on Lake Sebu, the thrilling 1.4km zipline over Seven Falls, T'boli cultural immersion tours, hiking trails, photography, strawberry picking, and natural hot springs. What type of adventure are you seeking?";
    }

    if (/plan|itinerary|trip|visit/.test(message)) {
        return "🗺️ Planning your Tupi adventure? I recommend 2-3 days minimum: Day 1 - Lake Sebu boat tours and T'boli cultural experiences, Day 2 - Seven Falls and zipline adventure, Day 3 - Strawberry farms and relaxation. Need specific details?";
    }

    if (/bye|goodbye|see you/.test(message)) {
        return "Goodbye! Have an amazing time exploring the beautiful tourist spots of Tupi. Safe travels!";
    }

    if (/thank/.test(message)) {
        return "You're welcome! Is there anything else about Tupi you'd like to know?";
    }

    return getDefaultResponse(message);
}

function toggleChatbot() {
    const chatbotWindow = document.getElementById('chatbot-window');
    const chatbotToggle = document.getElementById('chatbot-toggle');

    if (chatbotOpen) {
        chatbotWindow.style.display = 'none';
        chatbotToggle.style.display = 'flex';
        chatbotOpen = false;
    } else {
        chatbotWindow.style.display = 'flex';
        chatbotToggle.style.display = 'none';
        chatbotOpen = true;


        setTimeout(() => {
            document.getElementById('chatbot-input').focus();
        }, 100);
    }
}


function handleEnter(event) {
    if (event.key === 'Enter') {
        sendMessage();
    }
}


function sendMessage() {
    const input    = document.getElementById('chatbot-input');
    const message  = input.value.trim();

    if (message === '') return;

    addMessage(message, 'user');
    input.value = '';

    showTypingIndicator();

    fetch('chatbot_api.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ message: message })
    })
    .then(res => res.json())
    .then(data => {
        hideTypingIndicator();
        addMessage(data.response || "Sorry, I couldn't process that.", 'bot');
    })
    .catch(() => {
        hideTypingIndicator();
       
        const fallback = generateResponse(message);
        addMessage(fallback, 'bot');
    });
}


function addMessage(message, sender) {
    const messagesContainer = document.getElementById('chatbot-messages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `${sender}-message`;

    const messageContent = document.createElement('div');
    messageContent.className = 'message-content';
    messageContent.textContent = message;

    messageDiv.appendChild(messageContent);
    messagesContainer.appendChild(messageDiv);


    messagesContainer.scrollTop = messagesContainer.scrollHeight;
}


function showTypingIndicator() {
    const messagesContainer = document.getElementById('chatbot-messages');
    const typingDiv = document.createElement('div');
    typingDiv.className = 'bot-message';
    typingDiv.id = 'typing-indicator';

    const typingContent = document.createElement('div');
    typingContent.className = 'typing-indicator';
    typingContent.innerHTML = `
        <div class="typing-dots">
            <span></span>
            <span></span>
            <span></span>
        </div>
    `;

    typingDiv.appendChild(typingContent);
    messagesContainer.appendChild(typingDiv);
    messagesContainer.scrollTop = messagesContainer.scrollHeight;
}


function hideTypingIndicator() {
    const typingIndicator = document.getElementById('typing-indicator');
    if (typingIndicator) {
        typingIndicator.remove();
    }
}


function generateResponse(userMessage) {
    const message = userMessage.toLowerCase();


    if (message.includes('hi') || message.includes('hello') || message.includes('hey')) {
        return getRandomResponse(tupiKnowledge.greetings);
    }


    if (message.includes('lake sebu') || message.includes('sebu')) {
        return tupiKnowledge.tourist_spots.lake_sebu;
    }

    if (message.includes('seven falls') || message.includes('falls') || message.includes('waterfall')) {
        return tupiKnowledge.tourist_spots.seven_falls;
    }

    if (message.includes('tboli') || message.includes('t\'boli') || message.includes('indigenous') || message.includes('culture')) {
        return tupiKnowledge.tourist_spots.tboli_community;
    }

    if (message.includes('punta isla') || message.includes('resort')) {
        return tupiKnowledge.tourist_spots.punta_isla;
    }

    if (message.includes('strawberry') || message.includes('farm')) {
        return tupiKnowledge.tourist_spots.strawberry_farm;
    }

    // Activities
    if (message.includes('boat') || message.includes('boating')) {
        return tupiKnowledge.activities.boat_riding;
    }

    if (message.includes('zipline') || message.includes('zip line') || message.includes('adventure')) {
        return tupiKnowledge.activities.zipline;
    }

    if (message.includes('cultural tour') || message.includes('tradition')) {
        return tupiKnowledge.activities.cultural_tours;
    }

    if (message.includes('hiking') || message.includes('trekking') || message.includes('trail')) {
        return tupiKnowledge.activities.hiking;
    }

    if (message.includes('photo') || message.includes('picture') || message.includes('instagram')) {
        return tupiKnowledge.activities.photography;
    }

    if (message.includes('other') || message.includes('more attraction') || message.includes('else')) {
        return tupiKnowledge.tourist_spots.other_attractions;
    }


    if (message.includes('best time') || message.includes('when to visit') || message.includes('weather')) {
        return tupiKnowledge.travel_info.best_time;
    }

    if (message.includes('how to get') || message.includes('transportation') || message.includes('travel') || message.includes('bus')) {
        return tupiKnowledge.travel_info.getting_there;
    }

    if (message.includes('hotel') || message.includes('accommodation') || message.includes('stay') || message.includes('lodge')) {
        return tupiKnowledge.travel_info.accommodation;
    }

    if (message.includes('what to bring') || message.includes('pack') || message.includes('prepare')) {
        return tupiKnowledge.travel_info.what_to_bring;
    }

    if (message.includes('food') || message.includes('eat') || message.includes('restaurant') || message.includes('delicac')) {
        return tupiKnowledge.travel_info.local_food;
    }


    if (message.includes('tourist spot') || message.includes('attraction') || message.includes('places to visit') || message.includes('what to see')) {
        return "Tupi, South Cotabato offers incredible attractions! 🏞️ **Top destinations include:** Lake Sebu (pristine mountain lake with T'boli culture), Seven Falls (spectacular waterfall series with zipline), T'boli Community experiences (traditional crafts and cultural immersion), Punta Isla Resort (lakeside relaxation), strawberry farms (agritourism), and hot springs. Which destination interests you most?";
    }

    if (message.includes('activities') || message.includes('what to do') || message.includes('fun') || message.includes('adventure')) {
        return "🎯 **Amazing activities await you in Tupi!** Enjoy peaceful boat riding on Lake Sebu, experience the thrilling 1.4km zipline over Seven Falls, join T'boli cultural immersion tours, explore hiking trails with mountain views, capture stunning photography, try strawberry picking, and relax in natural hot springs. What type of adventure are you seeking?";
    }

    if (message.includes('plan') || message.includes('itinerary') || message.includes('trip') || message.includes('visit')) {
        return "🗺️ **Planning your Tupi adventure?** I recommend 2-3 days minimum: Day 1 - Lake Sebu boat tours and T'boli cultural experiences, Day 2 - Seven Falls and zipline adventure, Day 3 - Strawberry farms and relaxation. Best visited December-May for perfect weather. Need specific details about transportation, accommodation, or activities?";
    }


    if (message.includes('bye') || message.includes('goodbye') || message.includes('see you')) {
        return "Goodbye! Have an amazing time exploring the beautiful tourist spots of Tupi. Safe travels!";
    }


    if (message.includes('thank') || message.includes('thanks')) {
        return "You're welcome! I hope you have a wonderful time discovering the beauty of Tupi. Is there anything else about our tourist destinations you'd like to know?";
    }


    return getDefaultResponse(message);
}


function getRandomResponse(responses) {
    return responses[Math.floor(Math.random() * responses.length)];
}

function getDefaultResponse(message) {
    const defaultResponses = [
        "🏞️ I'm your dedicated Tupi tourism guide! I can help you discover amazing destinations like Lake Sebu, Seven Falls, T'boli culture, exciting activities, travel tips, and planning advice. What aspect of Tupi would you like to explore?",
        "✨ Welcome to Tupi, South Cotabato - where pristine lakes meet rich indigenous culture! Ask me about our top attractions, adventure activities, cultural experiences, or practical travel information. How can I help plan your perfect Tupi adventure?",
        "🎯 I specialize in everything Tupi tourism! From the breathtaking Lake Sebu and thrilling Seven Falls zipline to authentic T'boli cultural experiences - I'm here to help you discover it all. What interests you most about visiting Tupi?",
        "🗺️ Let me be your guide to Tupi's wonders! Whether you're planning your first visit or returning for more adventures, I can share details about attractions, activities, accommodations, dining, and travel tips. What can I help you with today?"
    ];

    return getRandomResponse(defaultResponses);
}


document.addEventListener('DOMContentLoaded', function () {
    console.log('Tupi Tourism Chatbot initialized successfully!');


    setTimeout(() => {
        if (!chatbotOpen) {

            const toggle = document.getElementById('chatbot-toggle');
            if (toggle) {
                toggle.style.animation = 'pulse 2s infinite';
            }
        }
    }, 2000);
});

document.addEventListener('DOMContentLoaded', function () {
    loadKnowledge();
    console.log('Tupi Tourism Chatbot initialized successfully!');

    setTimeout(() => {
        if (!chatbotOpen) {
            const toggle = document.getElementById('chatbot-toggle');
            if (toggle) toggle.style.animation = 'pulse 2s infinite';
        }
    }, 2000);
});
document.addEventListener('show.bs.modal', function () {
    if (chatbotOpen) {
        toggleChatbot();
    }
});


document.addEventListener('click', function (event) {
    if (window.innerWidth <= 768 && chatbotOpen) {
        const chatbotContainer = document.getElementById('chatbot-container');
        if (!chatbotContainer.contains(event.target)) {
            toggleChatbot();
        }
    }
});