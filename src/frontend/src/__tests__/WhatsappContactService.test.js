import WhatsappContactRepository from "@/plugins/whatsapp-messaging/repositories/WhatsappContactRepository.js"
import { WhatsappContactService } from "@/plugins/whatsapp-messaging/services/WhatsappContactService.js"

jest.mock(
  "@/plugins/whatsapp-messaging/repositories/WhatsappContactRepository.js",
  () => ({
    list: jest.fn(),
    stats: jest.fn(),
    bulk: jest.fn(),
    show: jest.fn(),
    optIn: jest.fn(),
    optOut: jest.fn(),
  }),
)

describe("WhatsappContactService", () => {
  let service

  beforeEach(() => {
    service = new WhatsappContactService()
    jest.clearAllMocks()
  })

  it("lists paginated customer consents", async () => {
    const payload = {
      data: [{ person_id: 1, name: "Alice", opt_in_status: "opted_in" }],
      meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 },
    }
    WhatsappContactRepository.list.mockResolvedValue({ data: payload })

    const result = await service.listContacts({ status: "opted_in", page: 1 })

    expect(WhatsappContactRepository.list).toHaveBeenCalledWith({
      status: "opted_in",
      page: 1,
    })
    expect(result).toEqual(payload)
  })

  it("fetches consent overview stats", async () => {
    const stats = {
      total_customers: 10,
      opted_in: 6,
      opted_out: 2,
      pending: 2,
    }
    WhatsappContactRepository.stats.mockResolvedValue({ data: { data: stats } })

    const result = await service.getStats()

    expect(WhatsappContactRepository.stats).toHaveBeenCalled()
    expect(result).toEqual(stats)
  })

  it("submits bulk consent updates", async () => {
    const responseData = {
      updated_count: 2,
      unchanged_count: 0,
      skipped_without_phone: [],
    }
    WhatsappContactRepository.bulk.mockResolvedValue({
      data: { data: responseData },
    })

    const result = await service.bulkConsent(
      "opt_in",
      [1, 2],
      "Registration drive",
    )

    expect(WhatsappContactRepository.bulk).toHaveBeenCalledWith({
      action: "opt_in",
      person_ids: [1, 2],
      consent_note: "Registration drive",
    })
    expect(result).toEqual(responseData)
  })
})
