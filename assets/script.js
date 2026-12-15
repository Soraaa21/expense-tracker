document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("searchExpense");
    const categoryFilter = document.getElementById("categoryFilter");
    const expenseTable = document.getElementById("expenseTable");

    // Expense search and category filtering
    if (expenseTable && searchInput && categoryFilter) {

        const tbody = expenseTable.querySelector("tbody");

        const rows = Array.from(tbody.querySelectorAll("tr"))
            .filter(row => row.cells.length === 6);

        const categories = new Set();

        rows.forEach(row => {
            categories.add(row.cells[1].textContent.trim());
        });

        // Populate category filter
        Array.from(categories).sort().forEach(category => {

            const option = document.createElement("option");

            option.value = category;
            option.textContent = category;

            categoryFilter.appendChild(option);

        });

        // Create no-results message
        const emptyRow = document.createElement("tr");
        const emptyCell = document.createElement("td");

        emptyCell.colSpan = 6;
        emptyCell.textContent = "No matching expenses found.";

        emptyRow.appendChild(emptyCell);
        emptyRow.hidden = true;

        tbody.appendChild(emptyRow);

        function filterExpenses() {

            const search = searchInput.value.toLowerCase().trim();
            const selectedCategory = categoryFilter.value;

            let visibleCount = 0;

            rows.forEach(row => {

                const description = row.cells[0].textContent.toLowerCase();
                const category = row.cells[1].textContent.trim();
                const date = row.cells[3].textContent.trim();

                const matchesSearch =
                    description.includes(search) ||
                    category.toLowerCase().includes(search) ||
                    date.includes(search);

                const matchesCategory =
                    selectedCategory === "" ||
                    category === selectedCategory;

                const visible = matchesSearch && matchesCategory;

                row.hidden = !visible;

                if (visible) {
                    visibleCount++;
                }

            });

            emptyRow.hidden =
                visibleCount > 0 || rows.length === 0;
        }

        searchInput.addEventListener("input", filterExpenses);

        categoryFilter.addEventListener("change", filterExpenses);

    }

    // Budget progress bar
    const budgetUsage = document.getElementById("budgetUsage");

    if (budgetUsage) {

        const budget = Number(budgetUsage.dataset.budget);
        const expenses = Number(budgetUsage.dataset.expenses);

        const progress = document.getElementById("budgetProgress");
        const percentage = document.getElementById("budgetPercentage");
        const message = document.getElementById("budgetMessage");

        if (budget <= 0) {

            progress.value = 0;

            percentage.textContent = "No budget set";

            message.textContent =
                "Set your monthly budget to monitor your spending.";

        } else {

            const usage = (expenses / budget) * 100;

            progress.value = Math.min(usage, 100);

            percentage.textContent = usage.toFixed(1) + "%";

            if (usage > 100) {

                message.textContent =
                    "Warning: You have exceeded your monthly budget!";

                message.classList.add("negative");
                progress.classList.add("over-budget");

            } else if (usage >= 80) {

                message.textContent =
                    "You are approaching your monthly budget limit.";

            } else {

                message.textContent =
                    "Your expenses are within your monthly budget.";

                message.classList.add("positive");

            }
        }
    }
});