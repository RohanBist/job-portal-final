import re

import nltk
from nltk.corpus import stopwords
from nltk.tokenize import wordpunct_tokenize

try:
    STOP_WORDS = set(stopwords.words("english"))
except LookupError:
    nltk.download("stopwords", quiet=True)
    STOP_WORDS = set(stopwords.words("english"))

TAG_RE = re.compile(r"<[^>]+>")
URL_RE = re.compile(r"(https?://\S+|www\.\S+)")
EMAIL_RE = re.compile(r"\S+@\S+")
NON_LETTER_RE = re.compile(r"[^a-z\s]")


def clean_text(text):
    """HTML removal -> lowercase -> strip punctuation/digits -> tokenize -> stop words."""
    if not isinstance(text, str):
        return ""
    text = TAG_RE.sub(" ", text)
    text = URL_RE.sub(" ", text)
    text = EMAIL_RE.sub(" ", text)
    text = text.lower()
    text = NON_LETTER_RE.sub(" ", text)
    tokens = [t for t in wordpunct_tokenize(text)
              if len(t) > 1 and t not in STOP_WORDS]
    return " ".join(tokens)