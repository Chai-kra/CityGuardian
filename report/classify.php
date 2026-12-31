<?php
require_once "../db.php"; // gives us $geminiApiKey

function generateAIDescription($imagePath, $userLocation = '') {
    $imageData = base64_encode(file_get_contents($imagePath));
    $mimeType = mime_content_type($imagePath);
 
    $sysInstruct = <<<SYS
        You are CityGuardian in Malaysia. Carefully observe the image and write ONE detailed paragraph describing the urban issue you see: 
        what it is, exactly where in the image it is located, how severe it visually looks, 
        and any other detail a city department would need in order to fix it. 
        Use the location text provided (if any) to add context such as road name or neighbourhood, 
        but never invent details that are not visible in the image or present in the location text.

        There are 6 possible issues: pothole, broken_streetlight, illegal_dumping, flooding, broken_trafficlight, damaged_public_facility.
 
        Respond ONLY with valid JSON in this exact format, nothing else:
        {
        "description": "One detailed paragraph describing the issue and where it is in the image"
        }
    SYS;
 
    $userText = "Analyze this image and describe the issue you see.\n";
    $userText .= "Location: " . ($userLocation !== '' ? $userLocation : "(none provided)");
 
    $data = [
        "system_instruction" => [
            "parts" => [["text" => $sysInstruct]]
        ],
        "contents" => [
            [
                "role" => "user",
                "parts" => [
                    ["text" => $userText],
                    [
                        "inline_data" => [
                            "mime_type" => $mimeType,
                            "data" => $imageData
                        ]
                    ]
                ]
            ]
        ]
    ];
 
    $result = callGemini($data);
    if (isset($result['error'])) {
        return $result;
    }
 
    return [
        "success"     => true,
        "description" => $result['data']['description'] ?? ''
    ];
}

function classifyIssue($imagePath, $aiDescription, $userLocation = '') {
    $imageData = base64_encode(file_get_contents($imagePath));
    $mimeType = mime_content_type($imagePath);

    $sysInstruct = <<<SYS
        You are CityGuardian in Malaysia. Your goal is to classify the issue below using the image, the location, and the description as evidence. 
        Treat the description as the confirmed account of the issue (it has been reviewed by the person reporting it).
        Use the image mainly to double check details like how severe it looks.
        
        There are 6 possible issues: pothole, broken_streetlight, illegal_dumping, flooding, broken_trafficlight, damaged_public_facility.
        There are 4 priority levels, depending on how severe the issue appears in the image: critical, high, medium, low.

        If the issue does not belong to any 6 of the issues mentioned, set issue as "general".

        Also provide a confidence score between 0 and 1 representing how certain you are about this classification,
        based on the image clarity, how typical the issue looks, and whether multiple issue types could plausibly apply.

        Respond ONLY with valid JSON in this exact format, nothing else:
        {
        "issue": "pothole" | "broken_streetlight" | "illegal_dumping" | "flooding" | "broken_trafficlight" | "damaged_public_facility" | "general",
        "facility_type": "sidewalk" | "kerb" | "guardrail" | "bus_stop" | "road_sign" | "traffic_mirror" | "public_toilet" | "playground" | "park" | "bench" | "exercise_equipment" | "gazebo" | null,
        "road_type": "federal" | "other" | null,
        "flood_source": "major_waterway" | "local_drain" | null,
        "priority": "critical" | "high" | "medium" | "low",
        "confidence": 0.0 to 1.0
        }
    SYS;

    $knowledge = <<<KNOWLEDGE
        pothole = a deep hole in a road. It forms when heavy cars and bad weather break down the pavement over time.
        Sometimes there might be some water in the potholes if the picture is taken after a rain.
        Uneven roads are also considered as potholes (in this case, set "priority" as "low")

        broken_streetlight = a road light that does not work. It stays dark at night. This makes the streets unsafe for people.
        It can also be that the streetlight is leaning to one side.

        illegal_dumping = throwing away trash in places where it does not belong, such as in forests, empty lots,
        or on roadsides, instead of using official trash bins or city dumps.

        flooding = when water covers land that is usually dry.

        broken_trafficlight = A broken or malfunctioning traffic light is any signal that fails to display its standard stop, 
        caution, or go sequence. This includes completely dark intersections, stuck lights, or signals flashing red or yellow in all directions, or other possible issues. 

        damaged_public_facility = a broken or ruined place and service that the government provides for everyone to use.


        If the issue is "pothole", "broken_streetlight" or "broken_trafficlight", identify the "road_type" from this link: 
        https://www.kkr.gov.my/sites/default/files/2022-10/JUPSemenanjungMalaysia.pdf
        Road names that appear in this link are federal roads, so set "road_type" as "federal", while road name that does not appear here are other types of roads, so set "road_type" as "other".
        If the issue is not "pothole", "broken_streetlight" or "broken_trafficlight", set "road_type" to null.

        If the issue is "illegal_dumping", set "priority" to "low".

        If the issue is "flooding", identify the "flood_source" based on the image:
        - "major_waterway" if the flooding involves a river, stream, or major drainage channel overflowing
        - "local_drain" if the flooding is from a clogged roadside drain, monsoon drain, or localized ponding on roads/residential areas with no visible river/major channel involved
        If the issue is not "flooding", set "flood_source" to null.
        If the issue is "flooding", set "priority" according to how high the water level goes.

        If the issue is "damaged_public_facility", identify the "facility_type" from this list:
        sidewalk, kerb, guardrail, bus_stop, road_sign, traffic_mirror, public_toilet, playground, park, bench, exercise_equipment, gazebo.
        If the issue is not "damaged_public_facility", set "facility_type" to null.
        If the issue is "damaged_public_facility", set "priority" to low unless the issue can hurt people.

        If the issue is "broken_trafficlight", set "priority" to "critical".

        If the issue is "broken_streetlight", set "priority" according to how serious is the issue. 
        If the road appears to be very dark because the streetlight is not working, set "priority" as high.
        If there is only one streetlight broken among many functioning streetlights, set "priority" as "low".
        If there is are two or more streetlight broken among many functioning streetlights, set "priority" as "medium".
        If the streetlight leans a little, set "priority" to "low".
        If the streetlight leans a lot until it lies on the ground, set "priority" to "critical".

        If the issue is "pothole", set "priority" according to whether the pothole may hurt people.
        If the pothole is so big that people can fall into it, set "priority" to "critical".
        If the pothole is small, set "priority" to "medium".
        If it is just uneven road, set "priority" to "low".

        Above all, notice that only issues that can cause harm to people will be set to "critical", 
        else set to "high", "medium" or "low" based on severity of the issue.

    KNOWLEDGE;

    $userText = "Classify this issue.\n";
    $userText .= $knowledge . "\n\n";
    $userText .= "Description (confirmed by reporter): " . $aiDescription . "\n";
    $userText .= "Location: " . ($userLocation !== '' ? $userLocation : "(none provided)");

    $data = [
        "system_instruction" => [
            "parts" => [["text" => $sysInstruct]]
        ],
        "contents" => [
            [
                "role" => "user",
                "parts" => [
                    ["text" => $userText],
                    [
                        "inline_data" => [
                            "mime_type" => $mimeType,
                            "data" => $imageData
                        ]
                    ]
                ]
            ]
        ]
    ];

    return callGemini($data);
}

// Tried in order. If Google reports that a model is busy, the next one is used.
const GEMINI_MODELS = [
    "gemini-3.5-flash" => 15, // model => seconds to wait for an answer
    "gemini-3.5-flash-lite" => 15,
    "gemini-2.5-flash" => 15,
];

function callGemini($data) {
    global $geminiApiKey;

    $payload = json_encode($data);
    $text = null;
    $error = "No response text";

    foreach (GEMINI_MODELS as $model => $timeout) {
        $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "x-goog-api-key: " . $geminiApiKey
        ]);

        $response = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $decoded = is_string($response) ? json_decode($response, true) : null;
        $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if ($text) {
            break;
        }

        $error = $curlError !== ""
            ? $curlError
            : "Gemini error $status: " . ($decoded['error']['message'] ?? "No response text");
        error_log("CityGuardian AI ($model): $error");

        // A rejected key or request fails the same way on every model.
        if (in_array($status, [400, 401, 403], true)) {
            break;
        }
    }

    if (!$text) {
        return ["error" => $error];
    }
 
    $text = preg_replace('/```json|```/', '', $text);
    $result = json_decode(trim($text), true);
 
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ["error" => "Could not parse AI response", "raw_text" => $text];
    }
 
    return ["success" => true, "data" => $result];
}
?>