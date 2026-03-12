
let chatbotOpen = false;


const tupiKnowledge = {
    greetings: [
        "Hello! I'm your Tupi Tourism Assistant. How can I help you explore the wonders of Tupi, South Cotabato today?",
        "Hi there! Welcome to Tupi Tourism Information. What amazing destinations would you like to discover?",
        "Greetings! I'm here to help you plan your perfect adventure in beautiful Tupi, South Cotabato - home to stunning lakes, waterfalls, and rich T'boli culture."
    ],

    tourist_spots: {
        "lake_sebu": "Lake Sebu is the crown jewel of Tupi tourism! This pristine mountain lake sits at 1,000 meters above sea level and is home to the indigenous T'boli people. The crystal-clear waters reflect the surrounding mountains, creating breathtaking scenery. You can enjoy peaceful boat rides, witness traditional T'boli cultural performances, and explore floating restaurants serving fresh tilapia. The lake is also the gateway to the famous Seven Falls.",

        "seven_falls": "The Seven Falls (Hikong Alu) is a spectacular series of waterfalls cascading down the mountainside near Lake Sebu. The most accessible falls offer stunning viewpoints and photo opportunities. Adventure seekers can experience the South Cotabato Zipline - one of the longest dual ziplines in Asia at 1.4 kilometers! You can also take boat rides to different falls or hike the scenic trails for closer encounters with nature.",

        "tboli_community": "Immerse yourself in the rich cultural heritage of the T'boli people, one of the Philippines' indigenous communities. Famous for their intricate T'nalak weaving using abaca fibers, traditional brass work, and colorful beadwork. Visit the T'boli Museum, watch cultural dance performances, learn about their dreamweaving traditions, and purchase authentic handicrafts directly from local artisans. The T'boli are known for their deep connection to Lake Sebu and their sustainable fishing practices.",

        "punta_isla": "Punta Isla Lake Resort is a premier lakeside destination offering comfortable accommodations with stunning Lake Sebu views. The resort features native-style cottages, floating restaurants, and various recreational activities. Perfect for families and couples seeking a peaceful retreat surrounded by nature. You can enjoy swimming, kayaking, and boat tours right from the resort.",

        "strawberry_farm": "Experience agritourism at its finest in Tupi's cool mountain climate! Visit local strawberry farms where you can pick your own fresh, sweet strawberries while enjoying the scenic mountain views. The farms also offer fresh strawberry products like jams, shakes, and desserts. It's a perfect activity for families and a great way to support local agriculture.",

        "other_attractions": "Tupi also offers hot springs for relaxation, beautiful rice terraces showcasing local agriculture, traditional markets where you can buy T'boli crafts and local produce, and scenic viewpoints perfect for sunrise and sunset photography."
    },

    activities: {
        "boat_riding": "Experience the tranquility of Lake Sebu with traditional boat rides aboard colorful bancas (outrigger boats). Glide across the mirror-like waters while enjoying 360-degree mountain views. Boat tours can take you to different parts of the lake, including visits to fish cages where you can learn about sustainable tilapia farming and even try your hand at fishing.",

        "zipline": "Get your adrenaline pumping with the South Cotabato Zipline adventure! At 1.4 kilometers long and reaching speeds up to 90 kph, it's one of Asia's longest dual ziplines. Soar 180 meters above the ground with breathtaking aerial views of the Seven Falls, Lake Sebu, and the surrounding rainforest. The experience includes safety briefings and professional equipment.",

        "cultural_tours": "Join guided cultural immersion tours with the T'boli community. Learn about their ancient traditions including the art of T'nalak weaving (using patterns from dreams), traditional music using instruments like the hegelong and kuglong, and participate in cultural dance performances. Visit traditional T'boli homes and learn about their sustainable lifestyle and deep spiritual connection to nature.",

        "hiking": "Explore diverse hiking trails ranging from easy lakeside walks to challenging mountain treks. Popular routes include the Seven Falls trail system, mountain viewpoints offering panoramic lake views, and forest paths where you can spot endemic birds and plants. Trails vary in difficulty, making them suitable for all fitness levels.",

        "photography": "Tupi is a photographer's paradise! Capture the golden hour reflections on Lake Sebu, dramatic waterfall shots at Seven Falls, colorful T'boli traditional costumes and crafts, scenic mountain landscapes, and vibrant sunsets. The area offers both landscape and cultural photography opportunities throughout the day."
    },

    travel_info: {
        "best_time": "The ideal time to visit Tupi is during the dry season from December to May, with March to May being perfect for outdoor activities. The weather is generally cool and pleasant year-round due to the elevation (1,000 meters above sea level). Expect temperatures between 18-28°C. The rainy season (June-November) brings lush greenery but may limit some outdoor activities.",

        "getting_there": "From General Santos City: Take a bus or van to Surallah (1.5 hours), then a habal-habal or tricycle to Lake Sebu (30 minutes). From Koronadal City: Direct buses to Surallah, then local transport to Lake Sebu. From Davao City: Fly to General Santos then follow the route above, or take a direct bus (4-5 hours). Within Lake Sebu, tricycles and habal-habal are available for local transportation.",

        "accommodation": "Choose from various options: Punta Isla Lake Resort (lakeside luxury), GreenBox Inn (budget-friendly), Lake Sebu Lodges (mid-range with lake views), traditional homestays with T'boli families (cultural immersion), and camping sites for adventure enthusiasts. Advance booking is recommended, especially during peak season and festivals.",

        "what_to_bring": "Essential items: Comfortable hiking shoes, light waterproof jacket, warm clothes for cool evenings, camera with extra batteries, sunscreen and hat, insect repellent, cash (limited ATM access), reusable water bottle, and swimwear for water activities. Don't forget respect for local customs when visiting T'boli communities.",

        "local_food": "Must-try dishes: Fresh tilapia prepared various ways (grilled, sinigang, sweet and sour), T'boli traditional foods like tinagtag (rice cake) and native vegetables, local coffee grown in the mountains, fresh strawberries and strawberry products, and kakanin (rice cakes) from local markets. Many restaurants offer floating dining experiences on the lake."
    }
};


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
    const input = document.getElementById('chatbot-input');
    const message = input.value.trim();

    if (message === '') return;


    addMessage(message, 'user');
    input.value = '';


    showTypingIndicator();


    setTimeout(() => {
        const response = generateResponse(message);
        hideTypingIndicator();
        addMessage(response, 'bot');
    }, 1000 + Math.random() * 1000);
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