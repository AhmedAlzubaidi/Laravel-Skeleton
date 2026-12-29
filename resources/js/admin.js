import { createApp } from "vue";
import Admin from "./admin/Admin.vue";
import "../css/admin.css";

const root = document.getElementById("admin");
const admin = JSON.parse(root.dataset.admin);
root.removeAttribute("data-admin");

createApp(Admin).provide("admin", admin).mount(root);
