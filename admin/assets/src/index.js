import {BitrixVue} from "ui.vue3";

import {MigrationApp} from "./components/MigrationApp";
import "./index.css";

BX.namespace("BX.SprintMigration");

BX.SprintMigration.createApp = function (node, props) {
    BitrixVue.createApp(MigrationApp, props).mount(node);
}
