document.addEventListener('DOMContentLoaded', () => {
    // 🔒 Check if assignment is already submitted
    const isSubmitted = document.body.innerText.includes("You have submitted this assignment");
    if (isSubmitted) return; // Stop script completely if submitted

    let idleSeconds = 0;
    const idleThreshold = 60;

    // 1️⃣ Floating Button
    const hintButton = document.createElement('button');
    hintButton.textContent = '❓ Ask for Hint';
    Object.assign(hintButton.style, {
        position: 'fixed',
        bottom: '20px',
        right: '20px',
        zIndex: '9999',
        background: '#0073e6',
        color: 'white',
        border: 'none',
        borderRadius: '8px',
        padding: '10px 16px',
        cursor: 'pointer',
        boxShadow: '0 2px 6px rgba(0,0,0,0.3)'
    });
    document.body.appendChild(hintButton);

    // 2️⃣ Modal
    const modal = document.createElement('div');
    modal.style.display = 'none';
    modal.style.position = 'fixed';
    modal.style.top = '50%';
    modal.style.left = '50%';
    modal.style.transform = 'translate(-50%, -50%)';
    modal.style.zIndex = '10000';
    modal.style.background = 'white';
    modal.style.border = '1px solid #ccc';
    modal.style.borderRadius = '8px';
    modal.style.padding = '20px';
    modal.style.maxWidth = '500px';
    modal.style.boxShadow = '0 4px 12px rgba(0,0,0,0.4)';
    modal.innerHTML = `
        <h3>Ask for a Hint</h3>
        <textarea id="hintQuestion" rows="4" style="width:100%;"></textarea><br><br>
        <button id="submitHint">Get Hint</button>
        <button id="closeHint" style="margin-left:10px;">Close</button>
        <div id="hintResult" style="margin-top:15px; background:#f0f8ff; padding:10px; border-radius:5px;"></div>
    `;
    document.body.appendChild(modal);

    // 3️⃣ Button opens modal
    hintButton.addEventListener('click', () => {
        modal.style.display = 'block';
    });

    // 4️⃣ Close button
    modal.querySelector('#closeHint').addEventListener('click', () => {
        modal.style.display = 'none';
        modal.querySelector('#hintResult').innerHTML = '';
    });

    // 5️⃣ Submit question
    modal.querySelector('#submitHint').addEventListener('click', async () => {
        const question = modal.querySelector('#hintQuestion').value.trim();
        if (!question) {
            alert('Please type your question.');
            return;
        }

        const formData = new FormData();
        formData.append('sesskey', M.cfg.sesskey);
        formData.append('question', question);

        const response = await fetch(M.cfg.wwwroot + '/local/learnohub/pages/get_hint.php', {
            method: 'POST',
            body: formData
        });

        const text = await response.text();
        modal.querySelector('#hintResult').innerHTML = text;
    });

    // 6️⃣ Idle detection – open modal automatically
    setInterval(() => {
        idleSeconds += 5;
        if (idleSeconds >= idleThreshold) {
            idleSeconds = 0;
            if (modal.style.display === 'none') {
                modal.style.display = 'block';
            }
        }
    }, 5000);

    // Reset idle timer on activity
    ['mousemove', 'keydown', 'scroll', 'click'].forEach(event => {
        window.addEventListener(event, () => idleSeconds = 0);
    });
});
