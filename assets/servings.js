(function () {
	"use strict";

	class Ingredient {
		constructor(referenceValue, reference) {
			this.referenceValue = this.getDecimalValue(referenceValue.trim());
			this.reference = reference;
		}

		getServingsValue(newServing, oldServing) {
			if (Number.isNaN(this.referenceValue) || !oldServing) {
				return null;
			}
			return (this.referenceValue * newServing) / oldServing;
		}

		calcAndRenderNewServingsValue(newServing, oldServing) {
			const scaled = this.getServingsValue(newServing, oldServing);
			if (scaled === null) {
				return;
			}

			if (this.referenceValue >= 10) {
				this.reference.textContent = Math.round(scaled).toString();
				return;
			}

			const rounded = Math.round(scaled * 100) / 100;
			if (Number.isInteger(rounded)) {
				this.reference.textContent = rounded.toString();
			} else {
				this.reference.textContent = this.decimalToKitchenFraction(rounded);
			}
		}

		decimalToKitchenFraction(decimal) {
			const whole = Math.floor(decimal);
			const frac = decimal - whole;

			const commonFractions = [
				{ val: 0, label: "" },
				{ val: 1 / 8, label: "1/8" },
				{ val: 1 / 4, label: "1/4" },
				{ val: 1 / 3, label: "1/3" },
				{ val: 1 / 2, label: "1/2" },
				{ val: 2 / 3, label: "2/3" },
				{ val: 3 / 4, label: "3/4" },
				{ val: 1, label: "1" }
			];

			let best = commonFractions[0];
			let minDiff = Infinity;
			for (const candidate of commonFractions) {
				const diff = Math.abs(frac - candidate.val);
				if (diff < minDiff) {
					minDiff = diff;
					best = candidate;
				}
			}

			if (minDiff <= 0.04) {
				if (best.val === 1) {
					return (whole + 1).toString();
				}
				if (best.val === 0) {
					return whole > 0 ? whole.toString() : decimal.toFixed(1).replace(/\.0$/, "");
				}
				return whole > 0 ? whole + " " + best.label : best.label;
			}

			return Number(decimal.toFixed(2)).toString();
		}

		getDecimalValue(value) {
			if (!value) {
				return NaN;
			}
			const normalized = value.replace(",", ".");
			if (normalized.includes("/")) {
				return this.fractionToDecimal(normalized);
			}
			return Number.parseFloat(normalized);
		}

		fractionToDecimal(fraction) {
			const simple = this.expandedFractionToSimple(fraction);
			const parts = simple.split("/");
			if (parts.length !== 2) {
				return NaN;
			}
			const num = Number.parseFloat(parts[0]);
			const den = Number.parseFloat(parts[1]);
			if (!den || Number.isNaN(num) || Number.isNaN(den)) {
				return NaN;
			}
			return num / den;
		}

		expandedFractionToSimple(fraction) {
			if (fraction.includes(" ")) {
				const factorSplit = fraction.split(/\s+/);
				const factor = Number.parseInt(factorSplit[0], 10);
				const fractionSplit = factorSplit[1].split("/");
				const numerator = Number.parseInt(fractionSplit[0], 10);
				const denominator = Number.parseInt(fractionSplit[1], 10);
				return factor * denominator + numerator + "/" + denominator;
			}
			return fraction;
		}
	}

	const servingsInput = document.querySelector(".witzleb-recipe input#servings_number");
	if (!servingsInput) {
		return;
	}

	const referenceServings = Number.parseFloat(servingsInput.value);
	const ingredientCells = document.querySelectorAll(".witzleb-recipe .ingredients-table tr > td:first-child");
	const ingredients = Array.from(ingredientCells).map(
		(cell) => new Ingredient(cell.textContent, cell)
	);

	function calculateServings() {
		const newPortion = Number.parseFloat(servingsInput.value);
		if (Number.isNaN(newPortion) || newPortion <= 0) {
			return;
		}
		for (let i = 0; i < ingredients.length; i++) {
			ingredients[i].calcAndRenderNewServingsValue(newPortion, referenceServings);
		}
	}

	servingsInput.addEventListener("input", calculateServings);
	servingsInput.addEventListener("change", calculateServings);
})();
