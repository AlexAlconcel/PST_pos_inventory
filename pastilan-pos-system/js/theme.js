const THEME_STORAGE_KEY = "pst-theme"

function applyTheme(theme) {
  const themeClass = theme === "light" ? "light" : "dark"
  const root = document.documentElement
  const body = document.body

  root.classList.remove("light", "dark")
  body.classList.remove("light", "dark")

  root.classList.add(themeClass)
  body.classList.add(themeClass)

  localStorage.setItem(THEME_STORAGE_KEY, themeClass)
  updateThemeToggle(themeClass)
}

function updateThemeToggle(theme) {
  const toggle = document.querySelector("[data-theme-toggle]")
  if (!toggle) return

  const label = toggle.querySelector("[data-theme-label]")
  const icon = toggle.querySelector("[data-theme-icon]")

  if (label) {
    label.textContent = theme === "light" ? "Light" : "Dark"
  }

  if (icon) {
    icon.textContent = theme === "light" ? "☀️" : "🌙"
  }

  toggle.setAttribute("aria-pressed", theme === "light" ? "true" : "false")
}

function initTheme() {
  const storedTheme = localStorage.getItem(THEME_STORAGE_KEY)
  const prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches
  const initialTheme = storedTheme || (prefersDark ? "dark" : "light")

  applyTheme(initialTheme)

  const toggles = document.querySelectorAll("[data-theme-toggle]")
  toggles.forEach((toggle) => {
    toggle.addEventListener("click", () => {
      const nextTheme = document.body.classList.contains("light") ? "dark" : "light"
      applyTheme(nextTheme)
    })
  })
}

document.addEventListener("DOMContentLoaded", initTheme)

