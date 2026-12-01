// PKAY Sales — Tailwind CDN config (served as static file, no unsafe-inline needed)
// Once you switch to CLI build, delete this file and the CDN script tag entirely.
tailwind.config = {
  theme: {
    extend: {
      colors: {
        pgreen:  { DEFAULT: '#0B3D2E', dark: '#0E4A38', light: '#1a5c45' },
        porange: { DEFAULT: '#FF6B00', light: '#ff8c33' },
        paper:   '#F6F7F2',
      },
      fontFamily: { sans: ['Manrope','Inter','system-ui','sans-serif'] }
    }
  }
}
