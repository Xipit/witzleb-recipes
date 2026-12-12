(function () {
	"use strict";

	const container = document.getElementById("witzleb-ingredient-groups");
	const hiddenInput = document.getElementById("witzleb_ingredients_json");
	const addGroupBtn = document.getElementById("witzleb-add-group");

	if (!container || !hiddenInput || !addGroupBtn) {
		return;
	}

	let groups = [];
	try {
		groups = JSON.parse(container.getAttribute("data-groups") || "[]");
	} catch (e) {
		groups = [];
	}
	if (!Array.isArray(groups) || groups.length === 0) {
		groups = [{ title: "", items: [{ amount: "", name: "" }] }];
	}

	function syncHidden() {
		hiddenInput.value = JSON.stringify(groups);
	}

	function render() {
		container.innerHTML = "";

		groups.forEach((group, gIdx) => {
			const card = document.createElement("div");
			card.className = "witzleb-group-card";

			const header = document.createElement("div");
			header.className = "witzleb-group-header";

			const titleInput = document.createElement("input");
			titleInput.type = "text";
			titleInput.placeholder = "Group heading (optional, e.g. Trocken, Flüssig, Teig)";
			titleInput.value = group.title || "";
			titleInput.addEventListener("input", () => {
				groups[gIdx].title = titleInput.value;
				syncHidden();
			});

			const removeGroupBtn = document.createElement("button");
			removeGroupBtn.type = "button";
			removeGroupBtn.className = "button button-link-delete";
			removeGroupBtn.textContent = "Remove Group";
			removeGroupBtn.addEventListener("click", () => {
				groups.splice(gIdx, 1);
				if (groups.length === 0) {
					groups.push({ title: "", items: [{ amount: "", name: "" }] });
				}
				render();
			});

			header.appendChild(titleInput);
			header.appendChild(removeGroupBtn);
			card.appendChild(header);

			const items = Array.isArray(group.items) ? group.items : [];
			items.forEach((item, iIdx) => {
				const row = document.createElement("div");
				row.className = "witzleb-ingredient-row";

				const amountInput = document.createElement("input");
				amountInput.type = "text";
				amountInput.className = "witzleb-amount";
				amountInput.placeholder = "Amount (200, 1/2)";
				amountInput.value = item.amount || "";
				amountInput.addEventListener("input", () => {
					groups[gIdx].items[iIdx].amount = amountInput.value;
					syncHidden();
				});

				const nameInput = document.createElement("input");
				nameInput.type = "text";
				nameInput.className = "witzleb-name";
				nameInput.placeholder = "Unit & ingredient (e.g. g Mehl, TL Backpulver <em>[1 TL ~ 5g]</em>)";
				nameInput.value = item.name || "";
				nameInput.addEventListener("input", () => {
					groups[gIdx].items[iIdx].name = nameInput.value;
					syncHidden();
				});

				const removeRowBtn = document.createElement("button");
				removeRowBtn.type = "button";
				removeRowBtn.className = "button";
				removeRowBtn.textContent = "×";
				removeRowBtn.title = "Remove ingredient";
				removeRowBtn.addEventListener("click", () => {
					groups[gIdx].items.splice(iIdx, 1);
					if (groups[gIdx].items.length === 0) {
						groups[gIdx].items.push({ amount: "", name: "" });
					}
					render();
				});

				row.appendChild(amountInput);
				row.appendChild(nameInput);
				row.appendChild(removeRowBtn);
				card.appendChild(row);
			});

			const actions = document.createElement("div");
			actions.className = "witzleb-group-actions";
			const addRowBtn = document.createElement("button");
			addRowBtn.type = "button";
			addRowBtn.className = "button button-small";
			addRowBtn.textContent = "+ Add Ingredient";
			addRowBtn.addEventListener("click", () => {
				groups[gIdx].items.push({ amount: "", name: "" });
				render();
			});
			actions.appendChild(addRowBtn);
			card.appendChild(actions);

			container.appendChild(card);
		});

		syncHidden();
	}

	addGroupBtn.addEventListener("click", () => {
		groups.push({ title: "", items: [{ amount: "", name: "" }] });
		render();
	});

	render();
})();
