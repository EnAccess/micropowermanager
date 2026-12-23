import { Paginator } from "@/Helpers/Paginator.js"
import { convertObjectKeysToCamelCase } from "@/Helpers/Utils.js"

export class OpenPaygoManagedDeviceService {
  constructor() {
    this.list = []
    this.paginator = new Paginator("/api/openpaygo-vending/devices")
  }

  updateList(rows) {
    this.list = rows.map(convertObjectKeysToCamelCase)
    return this.list
  }
}
