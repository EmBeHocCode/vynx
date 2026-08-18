module.exports = {
  darkMode: "class",
  content: [
    "./*.php",
    "./Frontend/**/*.php",
    "./auth/**/*.php",
    "./products/**/*.php",
    "./profile/**/*.php",
    "./assets/js/**/*.js"
  ],
  theme: {
    extend: {
      colors: {
        background: "#111318",
        secondary: "#73e930",
        error: "#ffb4ab",
        "on-surface": "#e2e2e9",
        "on-surface-variant": "#e6bcc2",
        "surface-container-lowest": "#0c0e13",
        "surface-container": "#1e1f25",
        "surface-container-high": "#282a2f",
        "surface-container-low": "#1a1b21",
        "surface-container-highest": "#33353a",
        "outline-variant": "#4a4c53",
        tertiary: "#3cd7ff",
        "accent-pink": "#ff006e",
        "accent-green": "#58CC02",
        "brand-bg": "#0a0c11",
        "glass-border": "#263241"
      },
      spacing: {
        "margin-mobile": "16px",
        gutter: "24px",
        "container-max": "1440px",
        "margin-desktop": "48px"
      },
      fontFamily: {
        "headline-lg": ["SVN Determination Sans", "Inter", "sans-serif"],
        "label-mono": ["JetBrains Mono", "monospace"],
        "body-lg": ["Inter", "sans-serif"],
        "body-md": ["Inter", "sans-serif"],
        "headline-md": ["SVN Determination Sans", "Inter", "sans-serif"],
        display: ["SVN Determination Sans", "Inter", "sans-serif"]
      },
      fontSize: {
        "headline-lg": ["clamp(1.75rem, 3vw, 2.5rem)", { lineHeight: "1.2", letterSpacing: "0", fontWeight: "700" }],
        "label-mono": ["0.875rem", { lineHeight: "1.5", letterSpacing: "0.05em", fontWeight: "500" }],
        "body-lg": ["1.125rem", { lineHeight: "1.6", fontWeight: "400" }],
        "body-md": ["1rem", { lineHeight: "1.5", fontWeight: "400" }],
        "headline-md": ["1.5rem", { lineHeight: "1.4", letterSpacing: "0", fontWeight: "600" }],
        display: ["clamp(2.5rem, 5vw, 4rem)", { lineHeight: "1.1", letterSpacing: "0", fontWeight: "800" }]
      }
    }
  },
  plugins: []
};
