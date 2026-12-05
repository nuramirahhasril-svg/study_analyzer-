document.addEventListener('DOMContentLoaded', () => {
    const analyzeBtn = document.getElementById('home-ai-analyze');
    const statusEl = document.getElementById('home-ai-status');
    const resultEl = document.getElementById('home-ai-result');
    const patternsList = document.getElementById('home-ai-patterns');
    const recText = document.getElementById('home-ai-rec-text');

    if (!analyzeBtn) return;

    analyzeBtn.addEventListener('click', async () => {
        if (!window.appData || !window.appData.aiData) {
            statusEl.textContent = "No data available to analyze yet. Study a bit more!";
            return;
        }

        statusEl.innerHTML = '<span class="ai-loading-text">Analyzing your study patterns</span>';
        resultEl.hidden = true;
        analyzeBtn.disabled = true;

        const data = window.appData.aiData;

        const prompt = `
        You are an AI Study Pattern Analyzer. I will give you a JSON object containing a student's study data.
        
        Your task:
        1. Identify 2 or 3 clear behavioral patterns.
        2. For EACH pattern, cite the exact subject, hour, or number from the JSON as evidence.
        3. Give ONE recommendation for their next session.

        CRITICAL RULE: Do NOT invent subjects. Only talk about subjects listed in the JSON.

        Return ONLY a JSON object in this exact format, with no extra text:
        {
          "patterns": [
            { "title": "...", "evidence": "...", "advice": "..." }
          ],
          "recommendation": "Study [Subject] for [X] minutes because..."
        }

        Here is the data:
        ${JSON.stringify(data)}
        `;

        try {
            if (typeof puter === 'undefined') {
                throw new Error("Puter SDK is not loaded. Check your header.");
            }

            const response = await puter.ai.chat(prompt, { model: 'gpt-4o-mini' });
            
            let responseText = "";
            if (typeof response === 'string') {
                responseText = response;
            } else if (response && response.message && response.message.content) {
                responseText = response.message.content;
            } else if (response && response.text) {
                responseText = response.text;
            } else {
                responseText = JSON.stringify(response);
            }

            let cleanResponse = responseText.replace(/```json/g, '').replace(/```/g, '').trim();
            const aiResult = JSON.parse(cleanResponse);

            patternsList.innerHTML = '';
            if (aiResult.patterns && aiResult.patterns.length > 0) {
                aiResult.patterns.forEach(pattern => {
                    const li = document.createElement('li');
                    li.className = 'ai-pattern-card';
                    
                    li.innerHTML = `
                        <h4>${pattern.title}</h4>
                        <p>${pattern.evidence}</p>
                        <div class="ai-advice">
                            <span>💡</span>
                            <span>${pattern.advice}</span>
                        </div>
                    `;
                    patternsList.appendChild(li);
                });
            }

            recText.textContent = aiResult.recommendation || "Keep up the good work!";

            statusEl.textContent = "";
            resultEl.hidden = false;

        } catch (error) {
            console.error("AI Error:", error);
            statusEl.textContent = "Error: " + (error.message || "Failed to analyze.");
        } finally {
            analyzeBtn.disabled = false;
        }
    });
});