from gtts import gTTS
with open('temp/pdf_text.txt', 'r', encoding='utf-8') as file:
    text = file.read()
tts = gTTS(text=text, lang='en')
tts.save('temp/output.mp3')
print("Audio saved as output.mp3")
