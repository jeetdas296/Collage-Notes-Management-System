import sys
import PyPDF2
import os
from bytez import Bytez
import re

def markdown_to_html(text: str) -> str:
    text = re.sub(r'^######\s+(.*)$', r'<h6>\1</h6>', text, flags=re.MULTILINE)
    text = re.sub(r'^#####\s+(.*)$', r'<h5>\1</h5>', text, flags=re.MULTILINE)
    text = re.sub(r'^####\s+(.*)$', r'<h4>\1</h4>', text, flags=re.MULTILINE)
    text = re.sub(r'^###\s+(.*)$', r'<h3>\1</h3>', text, flags=re.MULTILINE)
    text = re.sub(r'^##\s+(.*)$', r'<h2>\1</h2>', text, flags=re.MULTILINE)
    text = re.sub(r'^#\s+(.*)$', r'<h1>\1</h1>', text, flags=re.MULTILINE)
    text = re.sub(r'\*\*\*(.*?)\*\*\*', r'<b><i>\1</i></b>', text)
    text = re.sub(r'\*\*(.*?)\*\*', r'<b>\1</b>', text)
    text = re.sub(r'(?<!\*)\*(?!\*)(.*?)\*(?!\*)', r'<i>\1</i>', text)
    text = re.sub(r'_(.*?)_', r'<i>\1</i>', text)
    text = re.sub(r'~~(.*?)~~', r'<s>\1</s>', text)
    return text

if len(sys.argv) < 2:
    print("Error: PDF path not provided")
    sys.exit(1)

path = sys.argv[1]
if not path.lower().endswith(".pdf"):
    print("Error: Invalid file type (PDF required)")
    sys.exit(1)

if not os.path.isfile(path):
    print("Error: File not found")
    sys.exit(1)

pdffile = open(path,"rb")
pdf_reader = PyPDF2.PdfReader(pdffile)

key = "78bf51cd056c3df8b40807f39cd55b81"
sdk = Bytez(key)
model = sdk.model("Qwen/Qwen3-4B-Instruct-2507")

if key == "":
    print("API Key is missing")
    sys.exit(1)

combined_text = ""
try:
    with open(path, "rb") as pdffile:
        pdf_reader = PyPDF2.PdfReader(pdffile)

        for page_num, page in enumerate(pdf_reader.pages, start=1):
            pagetext = page.extract_text()
            if pagetext:
                combined_text += pagetext + "\n"
except Exception as e:
    print("Error reading PDF:", e)
    sys.exit(1)

if not combined_text.strip():
    print("Error: PDF contains no extractable text")
    sys.exit(1)
result = model.run([
  {
    "role": "user",
    "content": f"Summarize the following content in a clear, professional, and structured manner. Cover every major topic, subtopic, key point, and important detail. Use concise language while maintaining accuracy. Organize the summary using headings, bullet points, and short paragraphs for better readability. Do not skip any meaningful information. Here is the content to summarize: {combined_text}"
  }
  ])
if result and result.error == None:
  page_summary = result.output["content"]
  ps = markdown_to_html(page_summary)
  print(ps)
else:
  print(f"Model error {result.error}")