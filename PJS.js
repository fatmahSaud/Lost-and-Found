// Home Page - Show More / Show Less

let toggleButton = document.getElementById("toggleButton");
let stepsContent = document.getElementById("stepsContent");

if (toggleButton && stepsContent) {

    toggleButton.addEventListener("click", function() {

        if (stepsContent.style.display === "none") {

            stepsContent.style.display = "flex";
            toggleButton.textContent = "Show Less";

        } else {

            stepsContent.style.display = "none";
            toggleButton.textContent = "Show More";

        }

    });

}

// Lost Items - Search and Filter
// (filters the rows that PHP loaded from the database)

const lostSearch = document.getElementById("lostSearch");
const lostCategory = document.getElementById("lostCategory");

const lostRows = document.querySelectorAll(".item-table tbody tr");

function filterLostItems() {

    const searchValue = lostSearch.value.toLowerCase().trim();
    const selectedCategory = lostCategory.value;

    lostRows.forEach(function(row) {

        const itemName = row.cells[0].textContent.toLowerCase();
        const itemCategory = row.getAttribute("data-category");

        const matchesSearch = itemName.includes(searchValue);

        const matchesCategory =
            selectedCategory === "all" ||
            selectedCategory === itemCategory;

        if (matchesSearch && matchesCategory) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }

    });

}

if (lostSearch && lostCategory) {

    lostSearch.addEventListener("input", filterLostItems);
    lostCategory.addEventListener("change", filterLostItems);

}

// Found Items - Search and Filter
// (filters the rows that PHP loaded from the database)

const search = document.getElementById("search");
const category = document.getElementById("category");

const items = document.querySelectorAll("#foundItems tr");

function filterItems() {

    const searchValue = search.value.toLowerCase().trim();
    const selectedCategory = category.value;

    items.forEach(function(item) {

        const itemName = item.cells[0].textContent.toLowerCase();
        const itemCategory = item.getAttribute("data-category");

        const matchesSearch = itemName.includes(searchValue);

        const matchesCategory =
            selectedCategory === "all" ||
            selectedCategory === itemCategory;

        if (matchesSearch && matchesCategory) {
            item.style.display = "";
        } else {
            item.style.display = "none";
        }

    });

}

if (search && category) {

    search.addEventListener("input", filterItems);
    category.addEventListener("change", filterItems);

}

// Edit Form Validation (Lost Items and Found Items pages)

let editForm = document.getElementById("edit-form");

if (editForm) {

    let editMessage = document.createElement("p");
    editMessage.style.color = "red";
    editForm.appendChild(editMessage);

    editForm.addEventListener("submit", function(event) {

        let itemName = document.getElementById("item_name").value.trim();
        let itemCategory = document.getElementById("item_category").value;
        let itemLocation = document.getElementById("item_location").value.trim();
        let dateInput = document.getElementById("item_date");
        let itemDescription = document.getElementById("item_description");

        // "max" is today's date, written into the page by PHP
        let today = dateInput.max;

        let error = "";

        if (itemName === "") {
            error = "Please enter the item name.";
        }
        else if (itemCategory === "") {
            error = "Please select a category.";
        }
        else if (itemLocation === "") {
            error = "Please enter the location.";
        }
        else if (dateInput.value === "") {
            error = "Please select a date.";
        }
        else if (dateInput.value > today) {
            error = "The date cannot be in the future.";
        }
        else if (itemDescription && itemDescription.value.trim() === "") {
            error = "Please enter a description.";
        }

        if (error !== "") {
            event.preventDefault();
            editMessage.textContent = error;
        }

    });

}

// Report Page

let form = document.querySelector(".container form");
let reportType = document.getElementById("report-type");

if (form && reportType) {

    let message = document.createElement("p");
    form.appendChild(message);

    // Form Validation
    form.addEventListener("submit", function(event) {

        let name = document.getElementById("name").value.trim();
        let itemName = document.getElementById("item_name").value.trim();
        let itemCategory = document.getElementById("item_category").value;
        let purpose = document.getElementById("purpose").value.trim();
        let location = document.getElementById("location").value.trim();
        let dateInput = document.getElementById("date");
        let contact = document.getElementById("contact").value.trim();

        // "max" is today's date, written into the page by PHP
        let today = dateInput.max;

        let error = "";

        if (name === "") {
            error = "Please enter your name.";
        }
        else if (reportType.value === "") {
            error = "Please select a report type.";
        }
        else if (itemName === "") {
            error = "Please enter the item name.";
        }
        else if (itemCategory === "") {
            error = "Please select a category.";
        }
        else if (purpose === "") {
            error = "Please enter a description of the item.";
        }
        else if (location === "") {
            error = "Please enter the location.";
        }
        else if (dateInput.value === "") {
            error = "Please select a date.";
        }
        else if (dateInput.value > today) {
            error = "The date cannot be in the future.";
        }
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(contact) &&
                 !/^[0-9]{10}$/.test(contact)) {
            error = "Please enter a valid email or phone number.";
        }

        // Stop the form only if there is an error,
        // otherwise it is sent to PHP and saved in the database
        if (error !== "") {
            event.preventDefault();
            message.style.color = "red";
            message.textContent = error;
        }

    });

    // Dynamic Form
    function updatePlaceholders() {

        let location = document.getElementById("location");
        let purpose = document.getElementById("purpose");

        if (reportType.value === "lost") {
            location.placeholder = "Where did you lose the item?";
            purpose.placeholder = "Describe the lost item";
        }
        else if (reportType.value === "found") {
            location.placeholder = "Where did you find the item?";
            purpose.placeholder = "Describe the found item";
        }
        else {
            location.placeholder = "Enter the location";
            purpose.placeholder = "Enter the purpose of the report";
        }

    }

    reportType.addEventListener("change", updatePlaceholders);

    // Run once when the page opens (PHP may have already selected a type)
    updatePlaceholders();

}