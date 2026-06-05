let currentScheduleId = null;

// Define API_BASE at the top - FIXED
const API_BASE = "/schedule-management-system/api/";

// Load all schedules
function loadSchedules() {
  console.log("Fetching from:", API_BASE + "get_schedules.php");

  fetch(API_BASE + "get_schedules.php")
    .then((response) => {
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }
      return response.json();
    })
    .then((data) => {
      console.log("API Response:", data);
      if (data.success) {
        displaySchedules(data.data);
      } else {
        showError(data.message || "Failed to load schedules");
      }
    })
    .catch((error) => {
      console.error("Load error:", error);
      showError("Network error: " + error.message);
      document.getElementById("schedules-container").innerHTML =
        '<div class="loading" style="color: red;">Error loading schedules. Please check console.</div>';
    });
}

// Display schedules
function displaySchedules(schedules) {
  const container = document.getElementById("schedules-container");

  if (!schedules || schedules.length === 0) {
    container.innerHTML =
      '<div class="loading">No schedules found. Click "Add New Schedule" to create one.</div>';
    return;
  }

  container.innerHTML = schedules
    .map(
      (schedule) => `
            <div class="schedule-card">
                <div class="schedule-header" onclick="toggleSchedule(${schedule.id})">
                    <div>
                        <h2>${escapeHtml(schedule.phase_title)}</h2>
                        <div class="schedule-dates">
                            📅 ${formatDate(schedule.start_date)} - ${formatDate(schedule.end_date)}
                        </div>
                    </div>
                    <div class="item-actions" onclick="event.stopPropagation()">
                        <button class="btn btn-edit" onclick="editSchedule(${schedule.id})">✏️ Edit</button>
                        <button class="btn btn-delete" onclick="deleteSchedule(${schedule.id})">🗑️ Delete</button>
                    </div>
                </div>
                <div class="schedule-content" id="schedule-${schedule.id}">
                    ${
                      schedule.items && schedule.items.length > 0
                        ? `
                        <table class="schedule-table">
                            <thead>
                                <tr><th>Order</th><th>Title</th><th>Technology</th><th>Start Time</th><th>End Time</th></tr>
                            </thead>
                            <tbody>
                                ${schedule.items
                                  .map(
                                    (item) => `
                                    <tr>
                                        <td>${item.item_order}</td>
                                        <td>${escapeHtml(item.title)}</td>
                                        <td><strong>${escapeHtml(item.technology)}</strong></td>
                                        <td>${item.start_time}</td>
                                        <td>${item.end_time}</td>
                                    </tr>
                                `,
                                  )
                                  .join("")}
                            </tbody>
                        </table>
                    `
                        : "<p>No items in this schedule</p>"
                    }
                </div>
            </div>
        `,
    )
    .join("");
}

// Toggle schedule visibility
function toggleSchedule(scheduleId) {
  const content = document.getElementById(`schedule-${scheduleId}`);
  if (content) {
    content.classList.toggle("active");
  }
}

// Show add schedule form
function showAddScheduleForm() {
  currentScheduleId = null;
  document.getElementById("modal-title").textContent = "Add New Schedule";
  document.getElementById("schedule-form").reset();
  document.getElementById("schedule-id").value = "";

  // Reset items
  const container = document.getElementById("schedule-items-container");
  container.innerHTML = "";
  addScheduleItem(); // Add one empty item

  document.getElementById("schedule-modal").style.display = "block";
}

// Edit schedule
function editSchedule(scheduleId) {
  fetch(API_BASE + "get_schedules.php?id=" + scheduleId)
    .then((response) => {
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }
      return response.json();
    })
    .then((data) => {
      if (data.success && data.data) {
        const schedule = data.data;
        currentScheduleId = schedule.id;
        document.getElementById("modal-title").textContent = "Edit Schedule";
        document.getElementById("schedule-id").value = schedule.id;
        document.getElementById("phase-title").value = schedule.phase_title;
        document.getElementById("start-date").value = schedule.start_date;
        document.getElementById("end-date").value = schedule.end_date;

        const container = document.getElementById("schedule-items-container");
        container.innerHTML = "";

        if (schedule.items && schedule.items.length > 0) {
          schedule.items.forEach((item) => {
            addScheduleItem(item);
          });
        } else {
          addScheduleItem();
        }

        document.getElementById("schedule-modal").style.display = "block";
      } else {
        showError("Schedule not found");
      }
    })
    .catch((error) => {
      console.error("Edit error:", error);
      showError("Error loading schedule: " + error.message);
    });
}

// Add schedule item
function addScheduleItem(itemData = null) {
  const container = document.getElementById("schedule-items-container");
  const itemDiv = document.createElement("div");
  itemDiv.className = "schedule-item";

  itemDiv.innerHTML = `
        <div class="form-group">
            <label>Title:</label>
            <input type="text" class="item-title" value="${itemData ? escapeHtml(itemData.title) : ""}" required>
        </div>
        <div class="form-group">
            <label>Technology:</label>
            <input type="text" class="item-technology" value="${itemData ? escapeHtml(itemData.technology) : ""}" required>
        </div>
        <div class="form-group">
            <label>Start Time:</label>
            <input type="time" class="item-start-time" value="${itemData ? itemData.start_time : ""}" required>
        </div>
        <div class="form-group">
            <label>End Time:</label>
            <input type="time" class="item-end-time" value="${itemData ? itemData.end_time : ""}" required>
        </div>
        <button type="button" class="btn-remove" onclick="removeItem(this)">Remove</button>
        ${itemData && itemData.id ? `<input type="hidden" class="item-id" value="${itemData.id}">` : ""}
    `;

  container.appendChild(itemDiv);
}

// Remove item
function removeItem(button) {
  button.closest(".schedule-item").remove();
}

// Save schedule - FIXED URL
document
  .getElementById("schedule-form")
  .addEventListener("submit", function (e) {
    e.preventDefault();

    const scheduleId = document.getElementById("schedule-id").value;
    const formData = {
      phase_title: document.getElementById("phase-title").value,
      start_date: document.getElementById("start-date").value,
      end_date: document.getElementById("end-date").value,
      items: [],
    };

    // Add id only if editing
    if (scheduleId) {
      formData.id = parseInt(scheduleId);
    }

    // Validate dates
    if (new Date(formData.start_date) > new Date(formData.end_date)) {
      showError("End date must be after start date");
      return;
    }

    // Collect items
    const items = document.querySelectorAll(
      "#schedule-items-container .schedule-item",
    );
    if (items.length === 0) {
      showError("Please add at least one schedule item");
      return;
    }

    let isValid = true;
    items.forEach((item, index) => {
      const title = item.querySelector(".item-title").value;
      const technology = item.querySelector(".item-technology").value;
      const startTime = item.querySelector(".item-start-time").value;
      const endTime = item.querySelector(".item-end-time").value;

      if (!title || !technology || !startTime || !endTime) {
        isValid = false;
        showError("Please fill all item fields");
        return;
      }

      formData.items.push({
        item_order: index + 1,
        title: title,
        technology: technology,
        start_time: startTime,
        end_time: endTime,
      });
    });

    if (!isValid) return;

    // Determine action based on whether we have an id
    const action = scheduleId ? "update" : "add";
    const url =
      API_BASE + (scheduleId ? "update_schedule.php" : "add_schedule.php");

    console.log("Saving to:", url);
    console.log("Form data:", formData);

    fetch(url, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(formData),
    })
      .then((response) => {
        if (!response.ok) {
          throw new Error("HTTP error " + response.status);
        }
        return response.json();
      })
      .then((data) => {
        if (data.success) {
          closeModal();
          loadSchedules();
          showMessage("Schedule saved successfully!", "success");
        } else {
          showError(data.message || "Failed to save schedule");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showError("Network error: " + error.message);
      });
  });

// Delete schedule - FIXED URL
function deleteSchedule(scheduleId) {
  if (
    !confirm(
      "Are you sure you want to delete this schedule? This will also delete all items in it.",
    )
  )
    return;

  fetch(API_BASE + "delete_schedule.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      id: scheduleId,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        loadSchedules();
        showMessage("Schedule deleted successfully!", "success");
      } else {
        showError(data.message || "Failed to delete schedule");
      }
    })
    .catch((error) => {
      console.error("Delete error:", error);
      showError("Network error: " + error.message);
    });
}

// Helper functions
function closeModal() {
  document.getElementById("schedule-modal").style.display = "none";
}

function formatDate(dateString) {
  const date = new Date(dateString);
  return date.toLocaleDateString("en-US", {
    year: "numeric",
    month: "short",
    day: "numeric",
  });
}

function escapeHtml(text) {
  if (!text) return "";
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

function showMessage(message, type) {
  // Create a simple toast notification
  const toast = document.createElement("div");
  toast.style.position = "fixed";
  toast.style.top = "20px";
  toast.style.right = "20px";
  toast.style.backgroundColor = type === "success" ? "#48bb78" : "#f56565";
  toast.style.color = "white";
  toast.style.padding = "15px 20px";
  toast.style.borderRadius = "5px";
  toast.style.zIndex = "9999";
  toast.style.boxShadow = "0 2px 10px rgba(0,0,0,0.2)";
  toast.textContent = message;
  document.body.appendChild(toast);

  setTimeout(() => {
    toast.remove();
  }, 3000);
}

function showError(message) {
  showMessage(message, "error");
}

// Load schedules on page load
document.addEventListener("DOMContentLoaded", function () {
  console.log("Page loaded, fetching schedules...");
  console.log("API_BASE is set to:", API_BASE);
  loadSchedules();

  // Close modal when clicking outside
  window.onclick = function (event) {
    const modal = document.getElementById("schedule-modal");
    if (event.target === modal) {
      closeModal();
    }
  };
});
