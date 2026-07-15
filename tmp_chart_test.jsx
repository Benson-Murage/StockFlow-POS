import React from "react";
import { createRoot } from "react-dom/client";
import { SalesChart } from "./resources/js/Pages/Dashboard/Partials/SalesChart.jsx";

const chartData = [
  { date: "2026-07-12", sale: 222, cash: 222, profit: -13 },
  { date: "2026-07-13", sale: 27474, cash: 23474, profit: 3649 },
  { date: "2026-07-14", sale: 18972, cash: 18972, profit: 2537 },
];

function App() {
  return React.createElement(
    "div",
    { style: { display: "block", width: "600px", height: "250px" } },
    React.createElement(SalesChart, { chartData })
  );
}

const root = createRoot(document.getElementById("root"));
root.render(React.createElement(App));
setTimeout(() => {
  const svg = document.querySelector(".recharts-surface");
  const paths = document.querySelectorAll(".recharts-area-area, .recharts-area-curve, path");
  console.log("RENDER_CHECK svg_present=" + !!svg + " path_count=" + paths.length);
  const container = document.querySelector("[data-chart]");
  console.log("RENDER_CHECK chart_container_height=" + (container ? container.getBoundingClientRect().height : "none"));
}, 1500);
