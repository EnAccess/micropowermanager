jest.mock("../repositories/CurrencyRepository.js", () => ({}))
import { CurrencyListService } from "../services/CurrencyListService.js"

describe("CurrencyListService #currencyCodeForCountry", () => {
  const currencyListService = new CurrencyListService()
  currencyListService.updateList({
    NGN: { symbol: "₦" },
    USD: { symbol: "$" },
  })

  it("returns the currency of a country when it is in the currency list", () => {
    expect(currencyListService.currencyCodeForCountry("NG")).toEqual("NGN")
  })

  it("returns null when the country's currency is not in the currency list", () => {
    expect(currencyListService.currencyCodeForCountry("KE")).toBeNull()
  })

  it("returns null for an unknown country code", () => {
    expect(currencyListService.currencyCodeForCountry("XX")).toBeNull()
  })
})
