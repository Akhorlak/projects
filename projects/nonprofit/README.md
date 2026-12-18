# KoraCare website

Static, single-page site. Open `index.html` in a browser, or upload the folder to any static host (Netlify, Vercel, GitHub Pages).
No build step. Anime.js 3.2.1 loads from cdnjs; to self-host, download it into `assets/` and change the script tag.

## Replace before launch
- `assets/*.svg`: placeholder illustrations. Swap for licensed photos (keep file names or update the `<img>` tags; hero is 4:5, others 4:3). Update alt text.
- `CONFIG` block in `index.html`: focus areas, impact numbers (sample data), FAQ.
- `CONFIG.donateUrl`: your donation provider link (Stripe Payment Links, Givebutter, PayPal Giving, etc.). Until set, the button says donations aren't connected.
- `CONFIG.newsletterEndpoint`: POST endpoint accepting JSON `{email}` (Mailchimp, ConvertKit, a serverless function). Until set, nothing is saved.
- Contact details, social links, privacy policy and terms pages, trust-section documents, canonical URL and Open Graph image.
- Do not add certifications, tax-deductibility claims, or statistics until verified.
