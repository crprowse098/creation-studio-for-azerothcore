import { render } from "@solidjs/web";
import { CreaturePreview } from "./CreaturePreview.js";
import "./preview.css";

render(
    () => <CreaturePreview />,
    document.getElementById("root")!
);
