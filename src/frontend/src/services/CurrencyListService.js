import countryCurrencies from "@/assets/data/countryCurrencies.json"
import { ErrorHandler } from "@/Helpers/ErrorHandler.js"
import CurrencyRepository from "@/repositories/CurrencyRepository.js"

export class CurrencyListService {
  constructor() {
    this.repository = CurrencyRepository
    this.currencyList = []
  }

  updateList(currencyData) {
    this.currencyList = []

    for (let [k, v] of Object.entries(currencyData)) {
      let currency = {
        name: k,
        symbol: v.symbol,
      }
      this.currencyList.push(currency)
    }
  }
  currencyCodeForCountry(countryCode) {
    const currencyCode = countryCurrencies[countryCode]

    return this.currencyList.some((currency) => currency.name === currencyCode)
      ? currencyCode
      : null
  }

  async list() {
    try {
      let response = await this.repository.list()
      if (response.status === 200) {
        this.updateList(response.data.data)
        return this.currencyList
      } else {
        return new ErrorHandler(response.error, "http", response.status)
      }
    } catch (e) {
      let erorMessage = e.response.data.message
      return new ErrorHandler(erorMessage, "http")
    }
  }
}
