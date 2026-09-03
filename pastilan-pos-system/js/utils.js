// Utility functions for the POS system

// Format currency
function formatCurrency(amount) {
  return (
    "₱" +
    Number.parseFloat(amount)
      .toFixed(2)
      .replace(/\B(?=(\d{3})+(?!\d))/g, ",")
  )
}

// Show toast notification
function showToast(message, type = "info", duration = 3000) {
  const toast = document.createElement("div")
  toast.className = `toast toast-${type}`
  toast.textContent = message

  document.body.appendChild(toast)

  setTimeout(() => {
    toast.classList.add("show")
  }, 10)

  setTimeout(() => {
    toast.classList.remove("show")
    setTimeout(() => toast.remove(), 300)
  }, duration)
}

// Format date
function formatDate(date) {
  if (typeof date === "string") {
    date = new Date(date)
  }
  return date.toLocaleDateString("en-US", {
    year: "numeric",
    month: "short",
    day: "numeric",
  })
}

// Format time
function formatTime(date) {
  if (typeof date === "string") {
    date = new Date(date)
  }
  return date.toLocaleTimeString("en-US", {
    hour: "2-digit",
    minute: "2-digit",
  })
}

// API call helper
async function apiCall(url, options = {}) {
  try {
    const response = await fetch(url, {
      ...options,
      headers: {
        "Content-Type": "application/json",
        ...options.headers,
      },
    })

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`)
    }

    return await response.json()
  } catch (error) {
    console.error("API Error:", error)
    showToast("Error: " + error.message, "error")
    throw error
  }
}

// Update current time
function updateCurrentTime() {
  const element = document.getElementById("current-time")
  if (element) {
    const now = new Date()
    element.textContent = formatTime(now)
  }
}

// Initialize
document.addEventListener("DOMContentLoaded", () => {
  updateCurrentTime()
  setInterval(updateCurrentTime, 1000)
})
