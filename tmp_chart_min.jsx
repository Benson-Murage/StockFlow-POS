import React from "react";
import { createRoot } from "react-dom/client";
import { Area, AreaChart, ResponsiveContainer, LineChart, Line } from "recharts";

const data = [
  { date: "2026-07-12", sale: 222 },
  { date: "2026-07-13", sale: 27474 },
  { date: "2026-07-14", sale: 18972 },
];

function App() {
  return React.createElement(
    "div",
    null,
    React.createElement("h3", null, "EXPLICIT"),
    React.createElement(
      AreaChart,
      { width: 600, height: 250, data },
      React.createElement(Area, { dataKey: "sale", type: "natural", stroke: "#000", fill: "#0f0" })
    ),
    React.createElement("h3", null, "RESP_ASPECT"),
    React.createElement(
      ResponsiveContainer,
      { width: "100%", height: "100%", aspect: 2.4 },
      React.createElement(AreaChart, { data },
        React.createElement(Area, { dataKey: "sale", type: "natural", stroke: "#000", fill: "#00f" })
      )
    )
  );
}

const root = createRoot(document.getElementById("root"));
root.render(React.createElement(App));
setTimeout(() => {
  console.log("EXPLICIT_svg=" + !!document.querySelector("svg"));
  console.log("RESP_aspect_svg=" + (document.querySelectorAll("svg").length >= 2));
}, 1500);
