import { render } from "@solidjs/web";
import { ItemPreview } from "./ItemPreview.js";
import "./preview.css";

render(
    () => <ItemPreview />,
    document.getElementById("root")!
);
